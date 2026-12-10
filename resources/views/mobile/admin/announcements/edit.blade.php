<x-mobile-layout :title="'Edit Pengumuman'" :subtitle="$announcement->title" :backUrl="route('announcements.show', $announcement)" :hideBottomNav="true">
    <div class="p-4">
        @include('mobile.admin.announcements._form', ['announcement' => $announcement])
    </div>
</x-mobile-layout>
