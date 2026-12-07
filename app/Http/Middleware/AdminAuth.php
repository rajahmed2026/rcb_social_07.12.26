<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = session('admin_auth') && session('admin_user_id')
            ? User::with(['role.permissions', 'permissions'])->find(session('admin_user_id'))
            : null;

        if (! $user || ! $user->is_active) {
            $request->session()->forget([
                'admin_auth',
                'admin_user_id',
                'admin_user_name',
                'admin_user_role',
                'admin_user_avatar',
            ]);

            return redirect()->route('admin.login');
        }

        if (
            $request->routeIs('admin.roles.*', 'admin.permissions.*')
            && ! $user->isSuperAdmin()
        ) {
            abort(403);
        }

        if (
            $user->isViewer()
            && ! in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true)
        ) {
            $routeUser = $request->route('user');
            $routeUserId = $routeUser instanceof User ? (int) $routeUser->getKey() : (int) $routeUser;
            $isOwnProfileUpdate = $request->routeIs('admin.users.update')
                && in_array(strtoupper($request->method()), ['PUT', 'PATCH'], true)
                && $routeUserId === (int) $user->getKey();

            abort_unless($isOwnProfileUpdate, 403);
        }

        $request->attributes->set('adminUser', $user);

        return $next($request);
    }
}
