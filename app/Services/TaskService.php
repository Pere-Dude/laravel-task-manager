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

        // логирование
        activity()
            ->causedBy($author)
            ->performedOn($task)
            ->event('created')
            ->log(__('task.activity.task_created'));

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

        // логирование
        if ($task->status !== $oldStatus) {
            activity()
                ->causedBy($actor)
                ->performedOn($task)
                ->event('status_changed')
                ->withProperties([
                    'old' => $oldStatus->value,
                    'new' => $task->status->value,
                ])
                ->log(__('task.activity.status_changed'));
        }

        if ($task->assignee_id !== $oldAssignee) {
            $oldAssigneeUser = $oldAssignee ? User::find($oldAssignee) : null;
            $newAssigneeUser = $task->assignee_id ? User::find($task->assignee_id) : null;

            activity()
                ->causedBy($actor)
                ->performedOn($task)
                ->event('assignee_changed')
                ->withProperties([
                    'old' => $oldAssigneeUser->name ?? '-',
                    'new' => $newAssigneeUser->name ?? '-',
                ])
                ->log(__('task.activity.assignee_changed'));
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

        // логирование
        activity()
            ->causedBy($actor)
            ->performedOn($task)
            ->event('status_changed')
            ->withProperties(['old' => $oldStatus->value, 'new' => $newStatus->value])
            ->log(__('task.activity.status_changed'));

        return $task->fresh();
    }

    public function softDelete(Task $task, User $actor): void
    {
        $task->update(['deleted_by_id' => $actor->id]);
        $task->delete();

        activity()
            ->causedBy($actor)
            ->performedOn($task)
            ->event('deleted')
            ->log(__('task.activity.task_deleted'));
    }

    public function restore(Task $task, User $actor): void
    {
        $task->restore();
        $task->update(['deleted_by_id' => null]);

        activity()
            ->causedBy($actor)
            ->performedOn($task)
            ->event('restored')
            ->log(__('task.activity.task_restored'));
    }
}
