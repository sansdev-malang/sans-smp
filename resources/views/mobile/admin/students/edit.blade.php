<x-mobile-layout :title="'Edit Siswa'" :subtitle="$student->full_name . ' • NIS ' . ($student->nis ?? '-')" :backUrl="route('students.show', $student->id)" :hideBottomNav="true">
    @include('mobile.admin.students._mobile-form-theme')
    <div class="p-4 pb-10 saans-mobile-student-form">
        <form action="{{ route('students.update', $student->id, false) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.students._form')
        </form>
    </div>
</x-mobile-layout>
