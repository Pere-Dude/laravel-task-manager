<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TaskTrashController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewTrash', Task::class);

        $tasks = Task::onlyTrashed()
            ->with(['author', 'assignee', 'deletedBy'])
            ->orderByDesc('deleted_at')
            ->paginate(20);

        return view('admin.tasks.trash', compact('tasks'));
    }

    public function restore(Task $task, TaskService $service): RedirectResponse
    {
        $this->authorize('restore', $task);
        $service->restore($task);

        return redirect()->route('admin.tasks.trash')
            ->with('success', __('task.restored_success', ['title' => $task->title]));
    }
}
