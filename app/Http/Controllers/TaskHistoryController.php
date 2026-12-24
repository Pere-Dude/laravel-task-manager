<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class TaskHistoryController extends Controller
{
    public function index(Task $task): View
    {
        $this->authorize('view', $task);

        $activities = Activity::query()
            ->where('subject_type', Task::class)
            ->where('subject_id', $task->id)
            ->with(['causer', 'subject'])
            ->latest()
            ->paginate(30);

        return view('tasks.history', compact('task', 'activities'));
    }
}
