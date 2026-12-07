<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $actor = $this->actor($request);
        $search = trim((string) $request->get('search', ''));
        $role = (string) $request->get('role', '');
        $status = (string) $request->get('status', '');
        $limit = in_array((int) $request->get('limit', 10), [10, 25, 50, 100]) ? (int) $request->get('limit', 10) : 10;

        $allRoles = Role::orderBy('sort_order')->orderBy('id')->get();
        $visibleRoles = $actor->isSuperAdmin()
            ? $allRoles
            : $allRoles->filter(fn (Role $candidate) => (
                $candidate->hierarchyLevel() < $actor->hierarchyLevel()
                || $candidate->id === $actor->role_id
            ))->values();

        $query = User::with('role')->withCount('permissions');

        if (! $actor->isSuperAdmin()) {
            $lowerRoleIds = $allRoles
                ->filter(fn (Role $candidate) => $candidate->hierarchyLevel() < $actor->hierarchyLevel())
                ->pluck('id');

            $query->where(function ($users) use ($actor, $lowerRoleIds) {
                $users->where('id', $actor->id);

                if ($lowerRoleIds->isNotEmpty()) {
                    $users->orWhereIn('role_id', $lowerRoleIds);
                }
            });
        }

        if ($search !== '') {
            $query->where(function ($users) use ($search) {
                $users->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role !== '') {
            $query->where('role_id', (int) $role);
        }

        if ($status !== '') {
            $query->where('is_active', $status === '1' ? 1 : 0);
        }

        $roleOrderSql = 'CASE';
        $roleOrderBindings = [];
        foreach ($allRoles as $candidateRole) {
            $roleOrderSql .= ' WHEN role_id = ? THEN ?';
            $roleOrderBindings[] = $candidateRole->id;
            $roleOrderBindings[] = $candidateRole->hierarchyLevel();
        }
        $roleOrderSql .= ' ELSE 0 END DESC';

        $users = $query
            ->orderByRaw($roleOrderSql, $roleOrderBindings)
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$actor->id])
            ->orderBy('id')
            ->paginate($limit)
            ->appends($request->query());

        return view('backend.users.index', [
            'users' => $users,
            'filterSearch' => $search,
            'filterRole' => $role,
            'filterStatus' => $status,
            'filterLimit' => $limit,
            'roles' => $visibleRoles,
            'actor' => $actor,
            'canCreateUsers' => $actor->canCreateManagedUsers(),
        ]);
    }

    public function create(Request $request)
    {
        $actor = $this->actor($request);
        abort_unless($actor->canCreateManagedUsers(), 403);

        return view('backend.users.form', $this->formExtras(new User(), $actor, true));
    }

    public function store(Request $request)
    {
        $actor = $this->actor($request);
        abort_unless($actor->canCreateManagedUsers(), 403);

        $allowedRoles = $this->assignableRoles($actor);
        $allowedPermissions = $this->assignablePermissionIds($actor, $allowedRoles);
        $data = $this->validated($request, null, $allowedRoles, $allowedPermissions, true, $actor);
        $data['password'] = Hash::make($data['password']);
        $data['avatar'] = $this->uploadAvatar($request);
        $data['manager_id'] = $actor->isSuperAdmin()
            ? ($data['manager_id'] ?? null)
            : $actor->id;

        $user = User::create($data);
        $user->permissions()->sync($request->input('permissions', []));

        return redirect()->route('admin.users.index')->with('success', __('site.admin.saved'));
    }

    public function edit(Request $request, User $user)
    {
        $actor = $this->actor($request);
        $this->authorizeEdit($actor, $user);
        $canManageAccess = $actor->canManageUser($user);

        return view('backend.users.form', $this->formExtras($user, $actor, $canManageAccess));
    }

    public function update(Request $request, User $user)
    {
        $actor = $this->actor($request);
        $this->authorizeEdit($actor, $user);
        $canManageAccess = $actor->canManageUser($user);
        $allowedRoles = $canManageAccess ? $this->assignableRoles($actor) : collect();
        $allowedPermissions = $canManageAccess
            ? $this->assignablePermissionIds($actor, $allowedRoles)
            : collect();
        $data = $this->validated(
            $request,
            $user->id,
            $allowedRoles,
            $allowedPermissions,
            $canManageAccess,
            $actor
        );

        if ($request->filled('password')) {
            if ($user->is($actor) && ! Hash::check($request->input('old_password', ''), $user->password)) {
                return back()
                    ->withErrors(['old_password' => __('site.admin.wrong_old_password')])
                    ->withInput($request->except('password', 'old_password'));
            }

            $data['password'] = Hash::make($request->input('password'));
        } else {
            unset($data['password']);
        }

        if ($canManageAccess && $this->wouldRemoveLastSuperAdmin($user, $data)) {
            return back()
                ->withErrors(['role_id' => 'The last active Super Admin cannot be deactivated, demoted, or deleted.'])
                ->withInput();
        }

        if ($canManageAccess && $this->wouldStrandManagedUsers($user, (int) $data['role_id'])) {
            return back()
                ->withErrors(['role_id' => 'The selected role must remain higher than this user’s managed accounts.'])
                ->withInput();
        }

        if ($canManageAccess && $this->wouldOutrankManager($user, $data)) {
            return back()
                ->withErrors(['manager_id' => 'The manager must have a higher role than this account.'])
                ->withInput();
        }

        if ($canManageAccess && $actor->isSuperAdmin()) {
            $data['manager_id'] = $data['manager_id'] ?? null;
        }

        $data['avatar'] = $this->uploadAvatar($request) ?? $user->avatar;
        $user->update($data);

        if ($canManageAccess) {
            $preservedPermissionIds = $user->permissions()
                ->whereNotIn('permissions.id', $allowedPermissions)
                ->pluck('permissions.id')
                ->all();
            $user->permissions()->sync(array_merge(
                $preservedPermissionIds,
                $request->input('permissions', [])
            ));
        }

        if ($user->is($actor)) {
            return redirect()->route('admin.users.edit', $user)->with('success', __('site.admin.saved'));
        }

        return redirect()->route('admin.users.index')->with('success', __('site.admin.saved'));
    }

    public function destroy(Request $request, User $user)
    {
        $actor = $this->actor($request);
        abort_unless($actor->canManageUser($user), 403);

        if ($this->wouldRemoveLastSuperAdmin($user, [], true)) {
            abort(422, 'The last active Super Admin cannot be deleted.');
        }

        $user->managedUsers()->update(['manager_id' => $user->manager_id ?: $actor->id]);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', __('site.admin.deleted'));
    }

    private function formExtras(User $user, User $actor, bool $canManageAccess): array
    {
        $roles = $canManageAccess ? $this->assignableRoles($actor) : collect();
        $permissions = $canManageAccess
            ? $this->assignablePermissions($actor, $roles)
            : collect();
        $managers = $canManageAccess && $actor->isSuperAdmin()
            ? User::with('role')
                ->when($user->exists, fn ($query) => $query->where('id', '!=', $user->id))
                ->orderBy('name')
                ->get()
            : collect();
        $own = $user->exists
            ? $user->permissions()->whereIn('permissions.id', $permissions->pluck('id'))->pluck('permissions.id')->all()
            : [];
        $selected = old('permissions', $own ?: ($user->role?->permissions()->pluck('permissions.id')->all() ?? []));
        $rolePermissions = [];

        foreach ($roles as $role) {
            $rolePermissions[(string) $role->id] = $role->permissions()
                ->whereIn('permissions.id', $permissions->pluck('id'))
                ->pluck('permissions.id')
                ->all();
        }

        $byModule = $permissions->toBase()->groupBy(fn (Permission $permission) => explode('.', (string) $permission->slug)[0]);
        $groupMap = [
            'cricket' => ['icon' => 'fas fa-trophy', 'modules' => ['players', 'teams', 'tournaments', 'matches', 'squads', 'scoreboards']],
            'content' => ['icon' => 'fas fa-newspaper', 'modules' => ['news', 'gallery', 'applications', 'sponsors', 'faqs', 'sliders', 'role_icons']],
            'system' => ['icon' => 'fas fa-user-shield', 'modules' => ['dashboard', 'locations', 'users', 'roles', 'permissions', 'settings']],
        ];

        $permissionGroups = [];
        $usedModules = [];
        foreach ($groupMap as $key => $group) {
            $items = $byModule->only($group['modules'])->flatten(1)->values();
            $usedModules = array_merge($usedModules, $group['modules']);

            $permissionGroups[] = [
                'title' => __('site.admin.permission_groups.' . $key),
                'icon' => $group['icon'],
                'permissions' => $items,
            ];
        }

        $rest = $byModule->except($usedModules)->flatten(1)->values();
        if ($rest->isNotEmpty()) {
            $permissionGroups[] = [
                'title' => __('site.admin.permission_groups.other'),
                'icon' => 'fas fa-shapes',
                'permissions' => $rest,
            ];
        }

        return [
            'user' => $user,
            'roles' => $roles,
            'permissions' => $permissions,
            'permissionGroups' => array_values(array_filter($permissionGroups, fn ($group) => $group['permissions']->isNotEmpty())),
            'rolePermissions' => $rolePermissions,
            'selectedPermissions' => $selected,
            'canManageAccess' => $canManageAccess,
            'canAssignManager' => $actor->isSuperAdmin() && $canManageAccess,
            'canCreateUsers' => $actor->canCreateManagedUsers(),
            'managers' => $managers,
            'actorId' => $actor->id,
        ];
    }

    private function validated(
        Request $request,
        ?int $userId,
        Collection $allowedRoles,
        Collection $allowedPermissions,
        bool $canManageAccess,
        User $actor
    ): array {
        $emailRule = ['required', 'email', 'max:255'];
        $emailRule[] = $userId
            ? 'unique:users,email,' . $userId
            : 'unique:users,email';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'password' => $userId
                ? ['nullable', 'string', 'min:6']
                : ['required', 'string', 'min:6'],
        ];

        if ($canManageAccess) {
            $roleIds = $allowedRoles->pluck('id')->all();
            $permissionIds = $allowedPermissions->all();
            $rules += [
                'role_id' => ['required', 'integer', Rule::exists('roles', 'id'), Rule::in($roleIds)],
                'is_active' => ['nullable', 'boolean'],
                'permissions' => ['sometimes', 'array'],
                'permissions.*' => ['integer', 'distinct', Rule::exists('permissions', 'id'), Rule::in($permissionIds)],
            ];

            if ($actor->isSuperAdmin()) {
                $selectedRole = Role::find((int) $request->input('role_id'));
                $managerIds = $selectedRole
                    ? User::with('role')
                        ->get()
                        ->filter(fn (User $manager) => $manager->id !== $userId
                            && $manager->hierarchyLevel() > $selectedRole->hierarchyLevel())
                        ->pluck('id')
                        ->all()
                    : [];
                $rules['manager_id'] = ['nullable', 'integer', Rule::in($managerIds)];
            }
        }

        $data = $request->validate($rules);

        if ($canManageAccess) {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }

    private function assignableRoles(User $actor): Collection
    {
        return Role::orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (Role $role) => $actor->isSuperAdmin()
                || $role->hierarchyLevel() < $actor->hierarchyLevel())
            ->values();
    }

    private function assignablePermissions(User $actor, Collection $roles): Collection
    {
        if ($actor->isSuperAdmin()) {
            return Permission::orderBy('sort_order')->orderBy('id')->get();
        }

        $allowedIds = $actor->effectivePermissionIds();
        foreach ($roles as $role) {
            $allowedIds = $allowedIds->merge($role->permissions()->pluck('permissions.id'));
        }

        return Permission::whereIn('id', $allowedIds->unique())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function assignablePermissionIds(User $actor, Collection $roles): Collection
    {
        return $this->assignablePermissions($actor, $roles)->pluck('id');
    }

    private function actor(Request $request): User
    {
        return $request->attributes->get('adminUser')
            ?? User::with(['role.permissions', 'permissions'])->findOrFail((int) session('admin_user_id'));
    }

    private function authorizeEdit(User $actor, User $target): void
    {
        $canEditOwnProfile = $actor->is($target);
        abort_unless($actor->canManageUser($target) || $canEditOwnProfile, 403);
    }

    private function wouldRemoveLastSuperAdmin(User $user, array $data, bool $deleting = false): bool
    {
        if (! $user->isSuperAdmin()) {
            return false;
        }

        $nextRole = isset($data['role_id']) ? Role::find($data['role_id']) : $user->role;
        $nextActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $user->is_active;
        $remainsSuperAdmin = ! $deleting
            && $nextActive
            && $nextRole?->hierarchyLevel() === Role::LEVEL_SUPER_ADMIN;

        if ($remainsSuperAdmin) {
            return false;
        }

        $superAdminRoleIds = Role::all()
            ->filter(fn (Role $role) => $role->hierarchyLevel() === Role::LEVEL_SUPER_ADMIN)
            ->pluck('id');

        return User::whereIn('role_id', $superAdminRoleIds)
            ->where('is_active', true)
            ->count() <= 1;
    }

    private function wouldStrandManagedUsers(User $user, int $nextRoleId): bool
    {
        $nextRole = Role::find($nextRoleId);
        if (! $nextRole) {
            return false;
        }

        return $user->managedUsers()
            ->with('role')
            ->get()
            ->contains(fn (User $managed) => $managed->hierarchyLevel() >= $nextRole->hierarchyLevel());
    }

    private function wouldOutrankManager(User $user, array $data): bool
    {
        $nextRole = Role::find((int) $data['role_id']);
        $managerId = array_key_exists('manager_id', $data) ? $data['manager_id'] : $user->manager_id;
        $manager = $managerId ? User::with('role')->find($managerId) : null;

        return $nextRole && $manager
            && $nextRole->hierarchyLevel() >= $manager->hierarchyLevel();
    }

    private function uploadAvatar(Request $request): ?string
    {
        if (! $request->hasFile('avatar') || ! $request->file('avatar')->isValid()) {
            return null;
        }

        $file = $request->file('avatar');
        $filename = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '-' . time() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/avatars'), $filename);

        return 'uploads/avatars/' . $filename;
    }
}
