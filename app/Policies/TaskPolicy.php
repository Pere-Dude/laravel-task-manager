<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $task->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'manager', 'executor']);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->hasRole('admin')
        || ($user->hasAnyRole(['manager', 'executor']) && $user->id === $task->author_id);
    }

    public function changeStatus(User $user, Task $task): bool
    {
        return $user->hasRole('admin')
            || $user->id === $task->author_id
            || $user->id === $task->assignee_id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->hasRole('admin') || $user->id === $task->author_id;
    }

    public function restore(User $user, Task $task): bool
    {
        return $user->hasRole('admin');
    }

    public function assign(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'manager', 'executor']);
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function manageObservers(User $user, Task $task): bool
    {
        return $user->hasAnyRole(['admin', 'manager', 'executor']);
    }
}
