<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreObserverRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class ObserverController extends Controller
{
    public function store(StoreObserverRequest $request, Task $task): RedirectResponse
    {
        $task->observers()->syncWithoutDetaching([$request->validated('user_id')]);
        // TODO: event ObserverAdded

        return back()->with('success', __('task.observer_added'));
    }

    public function destroy(Task $task, User $user): RedirectResponse
    {
        $this->authorize('manageObservers', $task);
        $task->observers()->detach($user->id);
        // TODO: event ObserverRemoved

        return back()->with('success', __('task.observer_removed'));
    }
}
