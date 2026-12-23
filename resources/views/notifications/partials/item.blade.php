@php
    $data = $notification->data;
    $type = $notification->type;
    $isRead = $notification->read_at !== null;
@endphp

<div class="flex items-start gap-2">
    <div class="flex-1">
        @if($type === 'App\Notifications\TaskAssignedNotification')
            <p class="text-sm">
                <strong>{{ $data['actor_name'] }}</strong>
                {{ __('notification.task_assigned', ['title' => $data['task_title']]) }}
            </p>
        @elseif($type === 'App\Notifications\TaskStatusChangedNotification')
            <p class="text-sm">
                <strong>{{ $data['actor_name'] }}</strong>
                {{ __('notification.task_status_changed', [
                    'title' => $data['task_title'],
                    'old' => $data['old_status'],
                    'new' => $data['new_status'],
                ]) }}
            </p>
        @elseif($type === 'App\Notifications\CommentAddedNotification')
            <p class="text-sm">
                <strong>{{ $data['actor_name'] }}</strong>
                {{ __('notification.comment_added', ['title' => $data['task_title']]) }}
            </p>
            <p class="text-xs text-gray-500 mt-1">{{ $data['comment_body'] }}</p>
        @elseif($type === 'App\Notifications\CommentRepliedNotification')
            <p class="text-sm">
                <strong>{{ $data['actor_name'] }}</strong>
                {{ __('notification.comment_replied', ['title' => $data['task_title']]) }}
            </p>
            <p class="text-xs text-gray-500 mt-1">{{ $data['comment_body'] }}</p>
        @else
            <p class="text-sm">{{ __('notification.unknown') }}</p>
        @endif

        <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->format('d.m.Y H:i') }}</p>
    </div>

    <div class="flex flex-col gap-1">
        @if($data['url'] ?? null)
            <a href="{{ $data['url'] }}" class="text-blue-600 hover:underline text-xs">
                {{ __('notification.open') }}
            </a>
        @endif

        @if(!$isRead)
            <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-xs text-gray-500 hover:underline">
                    {{ __('notification.mark_read') }}
                </button>
            </form>
        @endif
    </div>
</div>