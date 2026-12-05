<x-mobile-layout :title="'Profil Pegawai'" :subtitle="$employee->niy ? 'NIY ' . $employee->niy : $employee->name" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" x-data="{ showDiplomaModal: false, diplomaLevel: 's1' }">

        <!-- BIODATA FORM -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Biodata Kepegawaian</h2>
            <form method="POST" action="{{ route('my-employee-profile.update') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-3 gap-2">
                    <input type="text" name="front_title" value="{{ old('front_title', $employee->front_title) }}" placeholder="Gelar Depan" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <input type="text" name="name" value="{{ old('name', $employee->raw_name ?? $employee->name) }}" required placeholder="Nama Lengkap" class="col-span-2 h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="back_title" value="{{ old('back_title', $employee->back_title) }}" placeholder="Gelar Belakang" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <select name="gender" required class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="Female" @selected(in_array($employee->gender, ['Female', 'P']))>Perempuan</option>
                        <option value="Male" @selected(in_array($employee->gender, ['Male', 'L']))>Laki-Laki</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="niy" value="{{ old('niy', $employee->niy) }}" placeholder="NIY" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <input type="text" name="nuptk" value="{{ old('nuptk', $employee->nuptk) }}" placeholder="NUPTK" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" placeholder="No. HP / WA" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <input type="email" name="email" value="{{ old('email', $employee->email) }}" placeholder="Email" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                </div>
                <textarea name="address" rows="2" placeholder="Alamat domisili" class="w-full p-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">{{ old('address', $employee->address) }}</textarea>
                <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Biodata</button>
            </form>
        </section>

        <!-- ARSIP IJAZAH PDF -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Arsip Ijazah (PDF)</h2>
                <button type="button" @click="showDiplomaModal = true" class="px-3 py-1.5 rounded-xl bg-[#009846]/12 text-[#009846] text-xs font-extrabold">+ Unggah</button>
            </div>
            <div class="space-y-2">
                @foreach($diplomaLevels as $lvlCode => $lvlName)
                    @php $dip = $diplomas->get($lvlCode); @endphp
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-800 dark:text-white">{{ $lvlName }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $dip ? ($dip->institution_name ?? 'Terunggah') . ($dip->graduation_year ? ' (' . $dip->graduation_year . ')' : '') : 'Belum diunggah' }}</p>
                        </div>
                        @if($dip)
                            <a href="{{ route('my-employee-profile.diplomas.download', $dip->id) }}" class="px-2.5 py-1.5 rounded-xl bg-[#009846] text-white text-[11px] font-bold shrink-0">Unduh</a>
                        @else
                            <button type="button" @click="diplomaLevel = '{{ $lvlCode }}'; showDiplomaModal = true" class="px-2.5 py-1.5 rounded-xl bg-slate-200 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-[11px] font-bold shrink-0">Upload</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <!-- UPLOAD DIPLOMA SHEET -->
        <div x-show="showDiplomaModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showDiplomaModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Unggah Ijazah PDF</h3>
                <form method="POST" action="{{ route('my-employee-profile.diplomas.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="level" x-model="diplomaLevel" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($diplomaLevels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <input type="text" name="institution_name" placeholder="Nama Sekolah / Universitas" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="graduation_year" placeholder="Tahun Lulus" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="text" name="diploma_number" placeholder="No. Ijazah" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <input type="file" name="file" accept="application/pdf" required class="w-full text-xs text-slate-500">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showDiplomaModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Unggah PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
