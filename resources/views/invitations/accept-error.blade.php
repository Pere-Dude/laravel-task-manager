<x-guest-layout>
    <div class="max-w-md mx-auto mt-8 p-6 bg-white rounded shadow">
        <p class="text-red-600">{{ $message }}</p>
        <a href="{{ route('login') }}" class="">{{ __('Back to login') }}</a>
    </div>
</x-guest-layout>
