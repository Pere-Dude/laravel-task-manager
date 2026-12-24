<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('task.history_title') }} - {{ $task->title }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div>
                <a href="{{ route('tasks.show', $task) }}" class="text-blue-600 hover:underline">
                    ← {{ __('task.back_to_task') }}
                </a>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    @if($activities->isEmpty())
                        <p class="text-gray-400 italic">
                            {{ __('task.no_history') }}
                        </p>
                    @else
                        <div class="space-y-4">
                            @foreach($activities as $activity)
                                <div class="flex gap-3 border-l-2 border-gray-200 dark:border-gray-700 pl-4">
                                    <div class="flex-1">
                                        <p class="text-sm">
                                            <strong>
                                                {{ $activity->causer?->name ?? __('task.system') }}
                                            </strong>
                                            - {{ $activity->description }}
                                        </p>

                                        @if($activity->properties->has('old') && $activity->properties->has('new'))
                                            <p class="text-xs text-gray-500 mt-1">
                                                @if($activity->event === 'status_changed')
                                                    {{ __('task.status.' . $activity->properties->get('old')) }}
                                                    →
                                                    {{ __('task.status.' . $activity->properties->get('new')) }}
                                                @else
                                                    {{ $activity->properties->get('old') }}
                                                    →
                                                    {{ $activity->properties->get('new') }}
                                                @endif
                                            </p>
                                        @endif

                                        <p class="text-xs text-gray-400 mt-1">
                                            {{ $activity->created_at->format('d.m.Y H:i') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            {{ $activities->links() }}
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>