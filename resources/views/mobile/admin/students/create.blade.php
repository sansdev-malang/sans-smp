<x-mobile-layout :title="'Tambah Siswa'" :subtitle="'Pendaftaran Siswa Baru'" :backUrl="route('students.index')" :hideBottomNav="true">
    <div class="p-4">
        <form action="{{ route('students.store', [], false) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin.students._form')
        </form>
    </div>
</x-mobile-layout>
