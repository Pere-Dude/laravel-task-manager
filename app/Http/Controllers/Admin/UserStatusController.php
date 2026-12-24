<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CannotDeleteLastAdminException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;

class UserStatusController extends Controller
{
    public function update(
        UpdateUserStatusRequest $request,
        User $user,
        UserService $userService
    ): RedirectResponse {
        try {
            if ($request->validated('is_active')) {
                $userService->activate($user, $request->user());
            } else {
                $userService->deactivate($user, $request->user());
            }
        } catch (CannotDeleteLastAdminException) {
            return back()->withErrors([
                'is_active' => __('user.last_admin_cannot_be_deactivated'),
            ]);
        }

        return back()->with('success', __('user.status_updated'));
    }
}
