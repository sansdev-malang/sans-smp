@php
    $user = auth()->user();
@endphp

<x-mobile-layout :title="'Semua Menu'" :subtitle="$user->name" :backUrl="route('dashboard')">
    <div class="p-4 space-y-4">
        @include('mobile.partials.all-menus-groups')
    </div>
</x-mobile-layout>
