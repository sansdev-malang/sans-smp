<x-mobile-layout :title="'Tambah Siswa'" :subtitle="'Pendaftaran Siswa Baru'" :backUrl="route('students.index')" :hideBottomNav="true">
    @include('mobile.admin.students._mobile-form-theme')
    <div class="p-4 pb-10 saans-mobile-student-form">
        <form action="{{ route('students.store', [], false) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin.students._form')
        </form>
    </div>
</x-mobile-layout>
