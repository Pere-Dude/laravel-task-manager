<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CannotDeleteLastAdminException;
use App\Exceptions\UserHasActiveTasksException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\Models\Role;

class UserRoleController extends Controller
{
    public function update(
        UpdateUserRoleRequest $request,
        User $user,
        UserService $userService
    ): RedirectResponse {
        $role = Role::findByName($request->validated('role'));

        try {
            $userService->updateRole($user, $role, $request->user());
        } catch (UserHasActiveTasksException) {
            return back()->withErrors([
                'role' => __('user.cannot_be_observer_with_tasks'),
            ]);
        } catch (CannotDeleteLastAdminException) {
            return back()->withErrors([
                'role' => __('user.last_admin_cannot_be_demoted'),
            ]);
        }

        return back()->with('success', __('user.role_updated'));
    }
}
