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
                </div>
            </div>

            {{-- Описание --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-2">{{ __('task.description') }}</h3>
                    <div class="whitespace-pre-wrap">{{ $task->description }}</div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>