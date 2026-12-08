<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Users') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    {{-- Фильтры --}}
                    <form method="GET" action="{{ route('users.index') }}" class="mb-6 flex gap-2 flex-wrap">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="{{ __('Search by name or email') }}"
                            class="border-gray-300 rounded"
                        >

                        <select name="role" class="border-gray-300 rounded">
                            <option value="">{{ __('All roles') }}</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}" @selected(request('role') === $role->name)>
                                    {{ ucfirst($role->name) }}
                                </option>
                            @endforeach
                        </select>

                        <select name="status" class="border-gray-300 rounded">
                            <option value="">{{ __('All') }}</option>
                            <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                        </select>

                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">
                            {{ __('Filter') }}
                        </button>
                        <a href="{{ route('users.index') }}" class="px-4 py-2 bg-gray-300 rounded">
                            {{ __('Reset') }}
                        </a>
                    </form>

                    {{-- Таблица --}}
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2">{{ __('Name') }}</th>
                                <th class="text-left py-2">{{ __('Email') }}</th>
                                <th class="text-left py-2">{{ __('Role') }}</th>
                                <th class="text-left py-2">{{ __('Status') }}</th>

                                <th class="text-left py-2">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr class="border-b">
                                    <td class="py-2">{{ $user->name }}</td>
                                    <td class="py-2">{{ $user->email }}</td>
                                    <td class="py-2">{{ $user->getRoleNames()->first() ?? '—' }}</td>
                                    <td class="py-2">
                                        @if ($user->is_active)
                                            <span class="text-green-600">{{ __('Active') }}</span>
                                        @else
                                            <span class="text-red-600">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>

                                    <td class="py-2">
                                        @can('updateRole', $user)
                                            <form method="POST" action="{{ route('admin.users.role.update', $user) }}" class="inline-flex gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="role" class="border-gray-300 rounded text-sm">
                                                    @foreach ($roles as $role)
                                                        <option value="{{ $role->name }}" @selected($user->hasRole($role->name))>
                                                            {{ ucfirst($role->name) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="px-2 py-1 text-sm bg-blue-600 text-white rounded">
                                                    {{ __('Save') }}
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.users.status.update', $user) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                                <button type="submit" class="px-2 py-1 text-sm rounded {{ $user->is_active ? 'bg-red-600 text-white' : 'bg-green-600 text-white' }}">
                                                    {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4">{{ __('No users found') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- Пагинация --}}
                    <div class="mt-4">
                        {{ $users->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>