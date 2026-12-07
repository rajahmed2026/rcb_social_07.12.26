<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('backend.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        if (Str::endsWith($email, '@gamil.com')) {
            $email = Str::replaceLast('@gamil.com', '@gmail.com', $email);
        }

        $user = User::where('email', $email)->first();

        if ($user && ! $user->is_active) {
            return back()->withErrors(['password' => __('site.admin.account_inactive')])->onlyInput('email');
        }

        if (! $user) {
            $user = $this->bootstrapSuperAdmin($email, $credentials['password']);
        } elseif (! Hash::check($credentials['password'], $user->password)) {
            if (! $user->isSuperAdmin() || ! $this->matchesBootstrapCredentials($email, $credentials['password'])) {
                return back()->withErrors(['password' => __('site.admin.wrong_credentials')])->onlyInput('email');
            }

            $user->password = Hash::make($credentials['password']);
            $user->save();
        }

        if (! $user || ! $user->is_active) {
            return back()->withErrors(['password' => __('site.admin.wrong_credentials')])->onlyInput('email');
        }

        $request->session()->regenerate();
        session([
            'admin_auth' => true,
            'admin_user_id' => $user->id,
            'admin_user_name' => $user->name,
            'admin_user_role' => $user->role?->display_name ?? 'Administrator',
            'admin_user_avatar' => $user->avatar,
        ]);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function bootstrapSuperAdmin(string $email, string $password): ?User
    {
        if (! $this->matchesBootstrapCredentials($email, $password)) {
            return null;
        }

        $role = Role::all()->first(
            fn (Role $role) => $role->hierarchyLevel() === Role::LEVEL_SUPER_ADMIN
        );

        if (! $role) {
            $role = Role::create([
                'name' => 'Super Admin',
                'name_bn' => 'সুপার অ্যাডমিন',
                'sort_order' => 1,
            ]);
        }

        return User::create([
            'name' => config('admin.name', 'Super Admin'),
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function matchesBootstrapCredentials(string $email, string $password): bool
    {
        $adminEmail = Str::lower(trim((string) config('admin.email')));
        $adminPassword = (string) config('admin.password');

        return $adminEmail !== ''
            && $adminPassword !== ''
            && hash_equals($adminEmail, $email)
            && hash_equals($adminPassword, $password);
    }
}
