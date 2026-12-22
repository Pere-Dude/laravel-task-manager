<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Events\TaskAssigned;
use App\Events\TaskStatusChanged;
use App\Exceptions\CannotAssignObserverException;
use App\Models\Task;
use App\Models\User;

class TaskService
{
    /**
     * @param array{
     *     title: string,
     *     description: string,
     *     status: string,
     *     priority: string,
     *     assignee_id?: int|null,
     *     due_date?: string|null,
     * } $data
     */
    public function create(User $author, array $data): Task
    {
        if (array_key_exists('assignee_id', $data) && $data['assignee_id'] !== null) {
            $assignee = User::find($data['assignee_id']);
            if ($assignee && $assignee->hasRole('observer')) {
                throw new CannotAssignObserverException;
            }
        }

        $task = Task::create([
            'author_id' => $author->id,
            ...$data,
        ]);

        if ($task->assignee_id) {
            event(new TaskAssigned($task, $author));
        }

        return $task;
    }

    public function update(Task $task, array $data, User $actor): Task
    {
        if (array_key_exists('assignee_id', $data) && $data['assignee_id'] !== null) {
            $assignee = User::find($data['assignee_id']);
            if ($assignee && $assignee->hasRole('observer')) {
                throw new CannotAssignObserverException;
            }
        }

        $oldAssignee = $task->assignee_id;
        $oldStatus = $task->status;

        $task->update($data);

        if ($task->assignee_id !== $oldAssignee) {
            event(new TaskAssigned($task, $actor));
        }

        if ($task->status !== $oldStatus) {
            event(new TaskStatusChanged($task, $oldStatus, $task->status, $actor));
        }

        return $task->fresh();
    }

    public function changeStatus(Task $task, User $actor, TaskStatus $newStatus): Task
    {
        $oldStatus = $task->status;

        $task->update(['status' => $newStatus]);

        if ($task->status !== $oldStatus) {
            event(new TaskStatusChanged($task, $oldStatus, $newStatus, $actor));
        }

        return $task->fresh();
    }

    public function softDelete(Task $task, User $actor): void
    {
        $task->update(['deleted_by_id' => $actor->id]);
        $task->delete();
        // TODO: event(new TaskDeleted($task, $actor)); — итерация 8
    }

    public function restore(Task $task): void
    {
        $task->restore();
        $task->update(['deleted_by_id' => null]);
        // TODO: event(new TaskRestored($task)); — итерация 8
    }
}
