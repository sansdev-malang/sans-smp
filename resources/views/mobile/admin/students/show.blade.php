<x-mobile-layout :title="$student->full_name" :subtitle="'NIS ' . ($student->nis ?? '-')" :backUrl="route('students.index')">
    <div class="p-4 space-y-4">

        <!-- PROFILE HERO -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-4">
            <div class="flex items-center gap-3.5">
                @if($student->student_photo_url)
                    <img src="{{ $student->student_photo_url }}" alt="{{ $student->full_name }}" class="w-16 h-16 rounded-2xl object-cover shrink-0">
                @else
                    <div class="w-16 h-16 rounded-2xl bg-[#009846]/12 text-[#009846] font-extrabold text-xl flex items-center justify-center shrink-0">
                        {{ $student->avatar_initials ?? strtoupper(substr($student->full_name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white truncate">{{ $student->full_name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-zinc-400">
                        {{ $student->classroom?->name ?? 'Belum ada rombel' }} &bull; {{ ucfirst($student->status ?? 'Aktif') }}
                    </p>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] text-[10px] font-bold">{{ $student->classroom?->classLevel?->name ?? 'SMP' }}</span>
                        @if($student->student_type === 'PDBK' || !empty($student->gpk_employee_id))
                            <span class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-700 text-[10px] font-bold">PDBK</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2 pt-1">
                <a href="{{ route('students.edit', $student->id) }}" class="h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                </a>
                <a href="{{ route('students.dossier.pdf', $student->id) }}" class="h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center gap-1">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i> PDF
                </a>
                @if($student->whatsapp_url)
                    <a href="{{ $student->whatsapp_url }}" target="_blank" class="h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] text-xs font-bold flex items-center justify-center gap-1">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i> WA Wali
                    </a>
                @endif
            </div>
        </section>

        <!-- DETAILS CARD -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3 text-xs">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Identitas & Keluarga</h3>
            <div class="divide-y divide-slate-100 dark:divide-zinc-800">
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">NIS / NISN</span><span class="font-bold text-right">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</span></div>
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">NIK</span><span class="font-bold text-right">{{ $student->nik ?? '-' }}</span></div>
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">TTL</span><span class="font-bold text-right">{{ $student->birth_place ?? '-' }}, {{ $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d M Y') : '-' }}</span></div>
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">Nama Ayah</span><span class="font-bold text-right">{{ $student->father_name ?? '-' }}</span></div>
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">Nama Ibu</span><span class="font-bold text-right">{{ $student->mother_name ?? '-' }}</span></div>
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">No. HP Wali</span><span class="font-bold text-right">{{ $student->parent_phone ?? '-' }}</span></div>
                <div class="py-2 flex justify-between gap-2"><span class="text-slate-500">Alamat</span><span class="font-bold text-right max-w-[60%]">{{ $student->address ?? '-' }}</span></div>
            </div>
        </section>
    </div>
</x-mobile-layout>
