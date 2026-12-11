<?php

namespace App\Services;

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
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assignee_id' => $data['assignee_id'] ?? null,
            'due_date' => $data['due_date'] ?? null,
        ]);

        return $task;
    }
}
