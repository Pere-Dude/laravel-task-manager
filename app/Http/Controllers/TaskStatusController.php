<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\ChangeTaskStatusRequest;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;

class TaskStatusController extends Controller
{
    public function update(ChangeTaskStatusRequest $request, Task $task, TaskService $service): RedirectResponse
    {
        $newStatus = TaskStatus::from($request->validated('status'));
        $service->changeStatus($task, $request->user(), $newStatus);

        return back()->with('success', __('task.status_updated'));
    }
}
