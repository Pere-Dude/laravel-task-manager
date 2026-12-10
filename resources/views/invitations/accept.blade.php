<x-guest-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div>
                <form method="POST" action="{{ route('invitations.accept.store', $token) }}" style="display: grid;">
                    @csrf
                    
                    <label for="name">
                        {{ __('common.name') }}
                    </label>

                    <input id="name" type="text" name="name" value="{{ old('name') }}" required>

                    @error('name')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror


                    <label for="password">
                        {{ __('common.password') }}
                    </label>

                    <input id="password" type="password" name="password" required>

                    @error('password')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror


                    <label for="password_confirmation">
                        {{ __('common.confirm_password') }}
                    </label>

                    <input id="password_confirmation" type="password" name="password_confirmation" required>
                    
                     @error('password_confirmation')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">
                        Submit
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>