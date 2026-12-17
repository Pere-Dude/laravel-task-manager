<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight">
            {{ __('task.index_title') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100 space-y-4">

                    @can('create', App\Models\Task::class)
                        <a href="{{ route('tasks.create') }}" class="inline-block px-4 py-2 bg-blue-600 text-white rounded">
                            {{ __('task.new_task') }}
                        </a>
                    @endcan

                    @can('viewTrash', App\Models\Task::class)
                        <a href="{{ route('admin.tasks.trash') }}" class="inline-block px-4 py-2 bg-gray-500 text-white rounded">
                            {{ __('task.trash') }}
                        </a>
                    @endcan

                    {{-- Вкладки --}}
                    @php
                        $currentTab = request('tab', 'all');
                        $tabs = [
                            'all' => __('task.tab_all'),
                            'mine' => __('task.tab_mine'),
                            'assigned' => __('task.tab_assigned'),
                            'observing' => __('task.tab_observing'),
                        ];
                    @endphp
                    <div class="flex gap-2 border-b">
                        @foreach ($tabs as $key => $label)
                            <a href="{{ request()->fullUrlWithQuery(['tab' => $key]) }}"
                               class="px-4 py-2 {{ $currentTab === $key ? 'border-b-2 border-blue-600 font-semibold' : 'text-gray-600' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    {{-- Фильтры --}}
                    <form method="GET" action="{{ route('tasks.index') }}" class="flex gap-2 flex-wrap">
                        @if($currentTab !== 'all')
                            <input type="hidden" name="tab" value="{{ $currentTab }}">
                        @endif

                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="{{ __('task.search_placeholder') }}" class="border-gray-300 rounded">

                        <select name="status" class="border-gray-300 rounded">
                            <option value="">{{ __('task.all_statuses') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        
                        <select name="priority" class="border-gray-300 rounded" >
                            <option value="">{{ __('task.all_priorities') }}</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>
                                    {{ $priority->label() }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">
                            {{ __('task.filter') }}
                        </button>

                        <a href="{{ route('tasks.index') }}" class="px-4 py-2 bg-gray-300 rounded">
                            {{ __('task.reset') }}
                        </a>
                    </form>

                    @php
                        $currentSort = request('sort', 'created_at');
                        $currentDir = request('dir', 'desc');
                    @endphp

                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2">
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'id', 'dir' => $currentSort === 'id' && $currentDir === 'asc' ? 'desc' : 'asc']) }}">
                                        ID
                                        @if($currentSort === 'id')
                                            {{ $currentDir === 'asc' ? '↑' : '↓' }}
                                        @endif
                                    </a>
                                </th>
                                <th class="text-left py-2">
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'title', 'dir' => $currentSort === 'title' && $currentDir === 'asc' ? 'desc' : 'asc']) }}">
                                        {{ __('task.task_title') }}
                                        @if($currentSort === 'title')
                                            {{ $currentDir === 'asc' ? '↑' : '↓' }}
                                        @endif
                                    </a>
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.task_status') }}
                                </th>
                                <th class="text-left py-2">
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'priority', 'dir' => $currentSort === 'priority' && $currentDir === 'asc' ? 'desc' : 'asc']) }}">
                                        {{ __('task.task_priority') }}
                                        @if($currentSort === 'priority')
                                            {{ $currentDir === 'asc' ? '↑' : '↓' }}
                                        @endif
                                    </a>
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.task_author') }}
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.task_assignee') }}
                                </th>
                                <th class="text-left py-2">
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => $currentSort === 'created_at' && $currentDir === 'asc' ? 'desc' : 'asc']) }}">
                                        {{ __('task.created_at') }}
                                        @if($currentSort === 'created_at')
                                            {{ $currentDir === 'asc' ? '↑' : '↓' }}
                                        @endif
                                    </a>
                                </th>
                                <th class="text-left py-2">
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'due_date', 'dir' => $currentSort === 'due_date' && $currentDir === 'asc' ? 'desc' : 'asc']) }}">
                                        {{ __('task.task_due_date') }}
                                        @if($currentSort === 'due_date')
                                            {{ $currentDir === 'asc' ? '↑' : '↓' }}
                                        @endif
                                    </a>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tasks as $task)
                                <tr class="border-b">
                                    <td class="py-2">{{ $task->id }}</td>
                                    <td class="py-2">
                                        <a href="{{ route('tasks.show', $task) }}" class="text-blue-600 hover:underline">
                                            {{ $task->title }}
                                        </a>
                                    </td>

                                    <td class="py-2">
                                        <span class="px-2 py-1 text-xs text-white rounded {{ $task->status->color() }}">
                                            {{ $task->status->label() }}
                                        </span>
                                    </td>

                                    <td class="py-2">
                                        <span class="px-2 py-1 text-xs text-white rounded {{ $task->priority->color() }}">
                                            {{ $task->priority->label() }}
                                        </span>
                                    </td>

                                    <td class="py-2">{{ $task->author->name }}</td>
                                    <td class="py-2">{{ $task->assignee?->name ?? '-' }}</td>
                                    <td class="py-2">{{ $task->created_at->format('d.m.Y H:i') }}</td>
                                    <td class="py-2">
                                        @if ($task->due_date)
                                            <span class="{{ $task->due_date->isPast() && ! $task->status->isFinal() ? 'text-red-600 font-semibold' : '' }}">
                                                {{ $task->due_date->format('d.m.Y') }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">{{ __('task.no_tasks') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="mt-4">
                        {{ $tasks->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
