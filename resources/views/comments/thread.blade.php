<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('comment.thread_title') }} - {{ $comment->task->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div>
                <a href="{{ route('tasks.show', $comment->task) }}" class="text-blue-600 hover:underline">
                    ← {{ __('comment.back_to_task') }}
                </a>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @include('comments.partials.node', [
                        'comment' => $comment,
                        'depth' => 0,
                        'maxDepth' => 999,
                        'task' => $comment->task,
                        'formAction' => route('comments.thread.store', $comment),
                    ])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
