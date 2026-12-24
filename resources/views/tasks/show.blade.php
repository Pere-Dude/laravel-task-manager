<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 flex-wrap">
            <h2 class="font-semibold text-xl leading-tight">
                {{ $task->title }}
            </h2>

            <span class="px-2 py-1 text-xs text-white rounded {{ $task->status->color() }}">
                {{ $task->status->label() }}
            </span>

            <span class="px-2 py-1 text-xs text-white rounded {{ $task->priority->color() }}">
                {{ $task->priority->label() }}
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="mb-4">
                <a href="{{ route('tasks.index') }}" class="text-blue-600 hover:underline">← {{ __('task.back_to_list') }}</a>
            </div>

            {{-- Мета-информация --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <dl class="grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm text-gray-500">{{ __('task.task_author') }}</dt>
                            <dd class="font-medium">{{ $task->author->name }}</dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">{{ __('task.task_assignee') }}</dt>
                            <dd class="font-medium">
                                @if($task->assignee)
                                    {{ $task->assignee->name }}
                                @else
                                    <span class="text-gray-400 italic">{{ __('task.unassigned') }}</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">{{ __('task.task_due_date') }}</dt>
                            <dd class="font-medium">
                                @if($task->due_date)
                                    <span class="{{ $task->due_date->isPast() && ! $task->status->isFinal() ? 'text-red-600 font-semibold' : '' }}">
                                        {{ $task->due_date->format('d.m.Y') }}
                                    </span>
                                @else
                                    <span class="text-gray-400 italic">—</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">{{ __('task.created_at') }}</dt>
                            <dd class="font-medium">{{ $task->created_at->format('d.m.Y H:i') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6 pt-6 border-t">
                        <div class="mb-4">
                            @can('update', $task)
                                    <a href="{{ route('tasks.edit', $task) }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                        {{ __('task.edit') }}
                                    </a>
                            @endcan

                            @can('delete', $task)
                                <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="inline"
                                    x-data @submit.prevent="if (confirm('{{ __('task.confirm_delete') }}')) $el.submit()">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded ms-3 hover:bg-red-700">
                                        {{ __('task.delete') }}
                                    </button>
                                </form>
                            @endcan

                            <a href="{{ route('tasks.history', $task) }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                                {{ __('task.history_title') }}
                            </a>
                        </div>

                        @can('changeStatus', $task)
                            <div>
                                <form method="POST" action="{{ route('tasks.status.update', $task) }}" class="inline-flex gap-2 items-center">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->value }}" @selected($task->status->value === $status->value)>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded text-sm">
                                        {{ __('task.change_status') }}
                                    </button>
                                </form>
                            </div>
                        @endcan

                    
                    </div>
                </div>
            </div>

            {{-- Наблюдатели --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-3">{{ __('task.observers') }}</h3>

                    {{-- Список текущих --}}
                    @if($task->observers->isNotEmpty())
                        <ul class="space-y-2 mb-4">
                            @foreach($task->observers as $observer)
                                <li class="flex items-center gap-2">
                                    <span>{{ $observer->name }} <span class="text-gray-500 text-sm">({{ $observer->email }})</span></span>

                                    @can('manageObservers', $task)
                                        <form method="POST" action="{{ route('tasks.observers.destroy', [$task, $observer]) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm" title="{{ __('task.remove_observer') }}">
                                                ×
                                            </button>
                                        </form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-gray-400 italic mb-4">{{ __('task.no_observers') }}</p>
                    @endif

                    {{-- Форма добавления --}}
                    @can('manageObservers', $task)
                        <form method="POST" action="{{ route('tasks.observers.store', $task) }}" class="flex gap-2 items-center">
                            @csrf
                            <select name="user_id" class="border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                                <option value="">{{ __('task.select_observer') }}</option>
                                @php
                                    $currentIds = $task->observers->pluck('id')->toArray();
                                    $availableUsers = $users->whereNotIn('id', $currentIds)
                                        ->where('id', '!=', $task->author_id)
                                        ->where('id', '!=', $task->assignee_id);
                                @endphp
                                @foreach($availableUsers as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded text-sm">
                                {{ __('task.add_observer') }}
                            </button>
                        </form>
                        @error('user_id')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    @endcan
                </div>
            </div>

            {{-- Описание --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-2">{{ __('task.description') }}</h3>
                    <div class="whitespace-pre-wrap">{{ $task->description }}</div>
                </div>
            </div>

            {{-- Комментарии--}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-4">{{ __('task.comments') }}</h3>
                    @can('create', [App\Models\Comment::class, $task])
                        <form method="POST" action="{{ route('comments.store', $task) }}" class="mb-6 space-y-2">
                            @csrf
                            <textarea name="body" rows="3" required
                                    class="w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="{{ __('comment.add') }}...">{{ old('body') }}</textarea>
                            @error('body')
                                <p class="text-red-600 text-sm">{{ $message }}</p>
                            @enderror
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">
                                {{ __('comment.add') }}
                            </button>
                        </form>
                    @else
                        @if($task->status === \App\Enums\TaskStatus::Draft)
                            <p class="text-gray-400 italic mb-4">{{ __('comment.draft_not_allowed') }}</p>
                        @endif
                    @endcan

                    @if($task->comments->isEmpty())
                        @if($task->status !== \App\Enums\TaskStatus::Draft)
                            <p class="text-gray-400 italic">{{ __('comment.no_comments') }}</p>
                        @endif
                    @else
                        <div class="space-y-4">
                            @foreach($task->comments->whereNull('parent_id') as $rootComment)
                                @include('comments.partials.node', [
                                    'comment' => $rootComment,
                                    'depth' => 0,
                                    'maxDepth' => $maxDepth,
                                    'task' => $task,
                                    'formAction' => route('comments.store', $task),
                                ])
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>