<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('notification.title') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            
            <div class="flex">
                <div class="flex gap-2">
                    <a href="{{ route('notifications.index') }}"
                    class="px-3 py-1 rounded text-sm {{ ! request('unread') ? 'bg-blue-600 text-white' : 'bg-gray-200' }}">
                        {{ __('notification.filter_all') }}
                    </a>
                    <a href="{{ route('notifications.index', ['unread' => 1]) }}"
                    class="px-3 py-1 rounded text-sm {{ request('unread') ? 'bg-blue-600 text-white' : 'bg-gray-200' }}">
                        {{ __('notification.filter_unread') }}
                    </a>
                </div>

                @if(auth()->user()->unreadNotifications()->count() > 0)
                    <form method="POST" action="{{ route('notifications.readAll') }}" style="margin-left:auto;">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded text-sm">
                            {{ __('notification.mark_all_read') }}
                        </button>
                    </form>
                @endif
            </div>

            @if($notifications->isEmpty())
                <div class="bg-white dark:bg-gray-800 p-6 rounded text-center text-gray-500">
                    {{ __('notification.none') }}
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 rounded shadow-sm divide-y">
                    @foreach($notifications as $notification)
                        <div class="p-4 {{ $notification->read_at ? 'bg-gray-50 dark:bg-gray-700' : 'bg-blue-50 dark:bg-gray-600' }}">
                            @include('notifications.partials.item', ['notification' => $notification])
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
