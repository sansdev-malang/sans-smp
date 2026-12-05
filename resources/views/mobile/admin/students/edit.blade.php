<x-mobile-layout :title="'Edit: ' . $student->full_name" :subtitle="'NIS ' . ($student->nis ?? '-')" :backUrl="route('students.show', $student->id)" :hideBottomNav="true">
    <div class="p-4">
        <form action="{{ route('students.update', $student->id, false) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.students._form')
        </form>
    </div>
</x-mobile-layout>
