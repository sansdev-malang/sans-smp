<x-mobile-layout :title="'Buat Pengumuman'" :subtitle="'Informasi Internal'" :backUrl="route('announcements.index')" :hideBottomNav="true">
    <div class="p-4">
        @include('mobile.admin.announcements._form')
    </div>
</x-mobile-layout>
