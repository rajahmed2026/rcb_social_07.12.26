<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Player;
use App\Models\Role;
use App\Models\Slider;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    private const RESOURCES = [
        'users' => [User::class, 'is_active'],
        'players' => [Player::class, 'status'],
        'player-frontend' => [Player::class, 'frontend_show'],
        'locations' => [Location::class, 'status'],
        'tournaments' => [Tournament::class, 'is_active'],
        'faqs' => [Faq::class, 'is_active'],
        'sliders' => [Slider::class, 'is_active'],
    ];

    public function toggle(Request $request, string $resource, int $id)
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);

        [$modelClass, $field] = self::RESOURCES[$resource];
        $record = $modelClass::query()->findOrFail($id);
        $actor = $request->attributes->get('adminUser');

        if ($record instanceof User) {
            abort_unless($actor instanceof User && $actor->canManageUser($record), 403);

            if ($record->is_active && $record->isSuperAdmin()) {
                $superAdminRoleIds = Role::all()
                    ->filter(fn (Role $role) => $role->hierarchyLevel() === Role::LEVEL_SUPER_ADMIN)
                    ->pluck('id');

                abort_if(
                    User::whereIn('role_id', $superAdminRoleIds)->where('is_active', true)->count() <= 1,
                    422,
                    'The last active Super Admin cannot be deactivated.'
                );
            }
        }

        $record->{$field} = ! (bool) $record->{$field};
        $record->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'active' => (bool) $record->{$field},
                'message' => __('site.admin.saved'),
            ]);
        }

        return redirect()->back()->with('success', __('site.admin.saved'));
    }
}
