<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight">
            {{ __('invitation.index_title') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">      
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    {{-- Фильтры --}}
                    <form method="GET" action="{{ route('admin.invitations.index') }}" class="mb-6 flex gap-2 flex-wrap">
                        <select name="status" class="border-gray-300 rounded">
                            <option value="">{{ __('common.All') }}</option>
                            <option value="active" @selected(request('status') === 'active')>{{ __('invitation.status_active') }}</option>
                            <option value="expired" @selected(request('status') === 'expired')>{{ __('invitation.status_expired') }}</option>
                            <option value="accepted" @selected(request('status') === 'accepted')>{{ __('invitation.status_accepted') }}</option>
                        </select>

                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">
                            {{ __('common.Filter') }}
                        </button>
                        <a href="{{ route('admin.invitations.index') }}" class="px-4 py-2 bg-gray-300 rounded">
                            {{ __('common.Reset') }}
                        </a>

                        <a href="{{ route('admin.invitations.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded" style="margin-left:auto;">
                            {{ __('invitation.create_title') }}
                        </a>
                    </form>

                    {{-- Таблица --}}
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2">{{ __('common.Email') }}</th>
                                <th class="text-left py-2">{{ __('common.Role') }}</th>
                                <th class="text-left py-2">{{ __('common.Status') }}</th>
                                <th class="text-left py-2">{{ __('common.Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invitations as $invitation)
                                <tr class="border-b">
                                    <td class="py-2">{{ $invitation->email }}</td>
                                    <td class="py-2">{{ ucfirst($invitation->role) }}</td>
                                    <td class="py-2">
                                        @if($invitation->isAccepted())
                                            {{ __('invitation.status_accepted')}}
                                        @elseif($invitation->isExpired())
                                            {{ __('invitation.status_expired')}}
                                        @else
                                            {{ __('invitation.status_active')}}
                                        @endif
                                    </td>
                                    <td class="py-2">
                                        @if($invitation->accepted_at === null)
                                            <form method="POST" action="{{ route('admin.invitations.destroy', $invitation) }}" class="inline"
                                                x-data @submit.prevent="if (confirm('{{ __('invitation.confirm_revoke') }}')) $el.submit()">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                                    {{ __('invitation.revoke') }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4">{{ __('invitation.no_invitations') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- Пагинация --}}
                    <div class="mt-4">
                        {{ $invitations->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>