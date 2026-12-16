@php
    use App\Enums\TaskStatus;
    use App\Enums\TaskPriority;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight">
            {{ __('task.new_task') }}
        </h2>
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

                    <form method="POST" action="{{ route('tasks.store') }}" class="space-y-4"
                        x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf

                        <div>
                            <label for="task-title" class="block font-medium text-sm">
                                {{ __('task.task_title') }}
                            </label>
                            <input id="task-title" type="text" name="title"
                                   value="{{ old('title') }}" required
                                   class="mt-1 block w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                            @error('title')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="task-description" class="block font-medium text-sm">
                                {{ __('task.description') }}
                            </label>
                            <textarea id="task-description" name="description" rows="6" required
                                      class="mt-1 block w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="task-status" class="block font-medium text-sm">
                                    {{ __('task.task_status') }}
                                </label>
                                <select id="task-status" name="status"
                                        class="mt-1 block w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}"
                                            @selected(old('status', TaskStatus::Draft->value) === $status->value)>
                                            {{ $status->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="task-priority" class="block font-medium text-sm">
                                    {{ __('task.task_priority') }}
                                </label>
                                <select id="task-priority" name="priority"
                                        class="mt-1 block w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority->value }}"
                                            @selected(old('priority', TaskPriority::Normal->value) === $priority->value)>
                                            {{ $priority->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('priority')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="task-assignee_id" class="block font-medium text-sm">
                                    {{ __('task.task_assignee') }}
                                </label>
                                <select id="task-assignee_id" name="assignee_id"
                                        class="mt-1 block w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                                    <option value="">{{ __('task.unassigned') }}</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}"
                                            @selected(old('assignee_id') == $user->id)>
                                            {{ $user->name }} ({{ $user->email }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('assignee_id')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="task-due_date" class="block font-medium text-sm">
                                    {{ __('task.task_due_date') }}
                                </label>
                                <input id="task-due_date" type="date" name="due_date"
                                       value="{{ old('due_date') }}"
                                       class="mt-1 block w-full border-gray-300 rounded dark:bg-gray-700 dark:text-gray-100">
                                @error('due_date')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="pt-4 flex gap-2">
                            <button type="submit" :disabled="submitting"
                                class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-show="!submitting">{{ __('task.submit') }}</span>
                                <span x-show="submitting">{{ __('task.submitting') }}...</span>
                            </button>
                            <a href="{{ route('tasks.index') }}" class="px-4 py-2 bg-gray-300 rounded">
                                {{ __('common.Cancel') }}
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>