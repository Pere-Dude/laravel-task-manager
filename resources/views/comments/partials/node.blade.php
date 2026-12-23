@php
    $depth = $depth ?? 0;
    $isDeleted = $comment->trashed();
    $isAtMaxDepth = $depth >= $maxDepth;
    $formAction = $formAction ?? route('comments.store', $task);
@endphp

<div id="comment-{{ $comment->id }}" class="border-l-2 border-gray-200 dark:border-gray-700 pl-4 {{ $depth > 0 ? 'mt-3' : '' }}">
    <div class="flex items-center gap-2 text-sm mb-1">
        <span class="font-semibold text-gray-800 dark:text-gray-200">
            {{ $comment->user->name }}
        </span>
        <span class="text-gray-500 text-xs">
            {{ $comment->created_at->format('d.m.Y H:i') }}
        </span>

        @if(! $isDeleted)
            @can('delete', $comment)
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="inline"
                      x-data @submit.prevent="if (confirm('{{ __('comment.confirm_delete') }}')) $el.submit()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-600 hover:text-red-800 text-xs">
                        {{ __('comment.delete') }}
                    </button>
                </form>
            @endcan
        @endif
    </div>

    {{-- Body --}}
    @if($isDeleted)
        <p class="text-gray-400 italic text-sm">{{ __('comment.deleted_placeholder') }}</p>
    @else
        <div class="whitespace-pre-wrap text-gray-900 dark:text-gray-100">{{ $comment->body }}</div>

        {{-- Кнопка ответить только если не deleted и не на максимально глубине --}}
        @if(! $isAtMaxDepth)
            @can('create', [App\Models\Comment::class, $task])
                <div x-data="{open: false}">
                    <button type="button" @click="open = !open" class="text-blue-600 hover:underline text-sm mt-1">
                        {{ __('comment.reply') }}
                    </button>

                    {{-- форма ответа --}}
                    <div x-show="open" x-cloak class="mt-2">
                        <form method="POST" action="{{ $formAction }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                            <textarea name="body" rows="2" required
                                    class="w-full border-gray-300 rounded text-sm dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="{{ __('comment.reply') }}..."></textarea>
                            <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded text-sm">
                                {{ __('comment.add') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endcan
        @else
            <a href="{{ route('comments.thread', $comment) }}" class="text-blue-600 hover:underline text-sm mt-1 inline-block">
                {{ __('comment.continue_thread') }} →
            </a>
        @endif
    @endif

    {{-- Рекурсивный рендер childs --}}
    @if(! $isAtMaxDepth)
        @foreach($comment->children as $child)
            @include('comments.partials.node', [
                'comment' => $child,
                'depth' => $depth + 1,
                'maxDepth' => $maxDepth,
                'task' => $task,
                'formAction' => $formAction,
            ])
        @endforeach
    @endif
</div>
