<x-mobile-layout :title="'Profil Pegawai'" :subtitle="$employee->niy ? 'NIY ' . $employee->niy : $employee->name" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4">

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

        <!-- PINTASAN DOKUMEN PEGAWAI -->
        <a href="{{ route('my-documents.index') }}"
           class="flex items-center justify-between gap-3 p-4 rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 shadow-2xs active:scale-[0.99] transition-transform">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="folder-open" class="w-5 h-5"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Dokumen Pegawai</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">Ijazah PDF, SK Unit, &amp; Dokumen Lainnya</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>
    </div>
</x-mobile-layout>
