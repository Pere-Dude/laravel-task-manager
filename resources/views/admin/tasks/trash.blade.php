<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 flex-wrap">
            <h2 class="font-semibold text-xl leading-tight">
                {{ __('task.trash_title') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4">
                <a href="{{ route('tasks.index') }}" class="text-blue-600 hover:underline">
                    ← {{ __('task.back_to_list') }}
                </a>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2 font-light text-gray-400">
                                    ID
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.task_title') }}
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.task_status') }}
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.task_author') }}
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.deleted_by') }}
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.deleted_at') }}
                                </th>
                                <th class="text-left py-2 font-light text-gray-400">
                                    {{ __('task.actions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tasks as $task)
                                <tr class="border-b">
                                    <td class="py-2">{{ $task->id }}</td>
                                    <td class="py-2">{{ $task->title }}</td>
                                    <td class="py-2">
                                        <span class="px-2 py-1 text-xs text-white rounded {{ $task->status->color() }}">
                                            {{ $task->status->label() }}
                                        </span>
                                    </td>
                                    <td class="py-2">{{ $task->author->name }}</td>
                                    <td class="py-2">{{ $task->deletedBy->name }}</td>
                                    <td class="py-2">{{ $task->deleted_at->format('d.m.Y H:i') }}</td>
                                    <td class="py-2">
                                        <form method="POST" action="{{ route('admin.tasks.restore', $task) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 bg-green-600 text-white rounded text-sm">
                                                {{ __('task.restore') }}
                                            </button>
                                        </form>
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
