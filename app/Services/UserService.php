<?php

namespace App\Services;

use App\Exceptions\CannotDeleteLastAdminException;
use App\Exceptions\UserHasActiveTasksException;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Contracts\Role;

class UserService
{
    public function updateRole(User $target, Role $newRole, User $actor): void
    {
        // Понижение в Observer только если нет задач
        if ($newRole->name === 'observer' && $this->hasAnyTasks($target)) {
            throw new UserHasActiveTasksException($target);
        }

        // Понижение admin - другая роль - проверить последний ли
        if ($target->hasRole('admin') && $newRole->name !== 'admin') {
            $this->ensureNotLastAdmin($target);
        }

        $target->syncRoles([$newRole]);

        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->event('role_changed')
            ->withProperties([
                'old' => $target->getRoleNames()->first(),
                'new' => $newRole->name,
            ])
            ->log('Role changed');
    }

    public function hasAnyTasks(User $user): bool
    {
        return Task::withTrashed()
            ->where(fn ($q) => $q->where('author_id', $user->id)->orWhere('assignee_id', $user->id))
            ->exists();
    }

    public function ensureNotLastAdmin(User $target): void
    {
        if (! $target->hasRole('admin')) {
            return;
        }

        if (! $target->is_active) {
            return;
        }

        $activeAdminCount = User::role('admin')->where('is_active', true)->count();

        if ($activeAdminCount <= 1) {
            throw new CannotDeleteLastAdminException($target);
        }
    }

    public function deactivate(User $target, User $actor): void
    {
        $this->ensureNotLastAdmin($target);

        $target->update(['is_active' => false]);

        DB::table('sessions')->where('user_id', $target->id)->delete();

        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->event('deactivated')
            ->log('User deactivated');
    }

    public function activate(User $target, User $actor): void
    {
        $target->update(['is_active' => true]);

        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->event('activated')
            ->log('User activated');
    }
}
