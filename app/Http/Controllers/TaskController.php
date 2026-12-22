<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Exceptions\CannotAssignObserverException;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Task::class);
        $query = Task::visibleTo($request->user())->with(['author', 'assignee']);

        if ($status = $request->query('status')) {
            if (in_array($status, array_column(TaskStatus::cases(), 'value'), true)) {
                $query->where('status', $status);
            }
        }

        if ($priority = $request->query('priority')) {
            if (in_array($priority, array_column(TaskPriority::cases(), 'value'), true)) {
                $query->where('priority', $priority);
            }
        }

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
            );
        }

        $currentTab = $request->query('tab', 'all');
        if ($currentTab === 'mine') {
            $query->mine($request->user());
        } elseif ($currentTab === 'assigned') {
            $query->where('assignee_id', $request->user()->id);
        } elseif ($currentTab === 'observing') {
            $query->whereHas('observers', fn ($q) => $q->where('users.id', $request->user()->id));
        }

        $allowedSorts = ['id', 'created_at', 'due_date', 'priority', 'title'];
        $sort = in_array($request->query('sort'), $allowedSorts, true)
            ? $request->query('sort')
            : 'created_at';
        $dir = in_array($request->query('dir'), ['asc', 'desc'], true)
            ? $request->query('dir')
            : 'desc';

        $query->orderBy($sort, $dir);

        $tasks = $query->paginate(20)->withQueryString();

        $statuses = TaskStatus::cases();
        $priorities = TaskPriority::cases();

        return view('tasks.index', compact('tasks', 'statuses', 'priorities', 'currentTab'));
    }

    public function create(): View
    {
        $this->authorize('create', Task::class);

        $users = User::where('is_active', true)
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'observer'))
            ->orderBy('name')
            ->get();

        $statuses = TaskStatus::cases();
        $priorities = TaskPriority::cases();

        return view('tasks.create', compact('users', 'statuses', 'priorities'));
    }

    public function show(Task $task): View
    {
        $this->authorize('view', $task);

        $task->load([
            'author',
            'assignee',
            'observers',
            'comments' => fn ($q) => $q->getQuery()->withTrashed()->with([
                'user', 'parent',
                'children' => fn ($q) => $q->getQuery()->withTrashed()->with([
                    'user',
                    'children' => fn ($q) => $q->getQuery()->withTrashed()->with([
                        'user',
                        'children' => fn ($q) => $q->getQuery()->withTrashed()->with('user'),
                    ]),
                ]),
            ]),
        ]);

        $statuses = TaskStatus::cases();
        $users = User::where('is_active', true)->get();

        return view('tasks.show', compact('task', 'statuses', 'users'));
    }

    public function store(StoreTaskRequest $request, TaskService $service): RedirectResponse
    {
        try {
            $task = $service->create($request->user(), $request->validated());
        } catch (CannotAssignObserverException) {
            return back()->withInput()
                ->withErrors(['assignee_id' => __('task.cannot_assign_observer')]);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', __('task.created_success', ['title' => $task->title]));
    }

    public function edit(Task $task): View
    {
        $this->authorize('update', $task);
        $task->load(['author', 'assignee']);

        $users = User::where('is_active', true)
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'observer'))
            ->orderBy('name')
            ->get();

        $statuses = TaskStatus::cases();
        $priorities = TaskPriority::cases();

        return view('tasks.edit', compact('task', 'users', 'statuses', 'priorities'));
    }

    public function update(UpdateTaskRequest $request, Task $task, TaskService $service): RedirectResponse
    {
        try {
            $task = $service->update($task, $request->validated(), $request->user());
        } catch (CannotAssignObserverException) {
            return back()->withInput()
                ->withErrors(['assignee_id' => __('task.cannot_assign_observer')]);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', __('task.updated_success', ['title' => $task->title]));
    }

    public function destroy(Request $request, Task $task, TaskService $service): RedirectResponse
    {
        $this->authorize('delete', $task);
        $service->softDelete($task, $request->user());

        return redirect()->route('tasks.index')
            ->with('success', __('task.deleted_success', ['title' => $task->title]));
    }
}
