<x-mobile-layout title="Tipe Izin Pegawai" subtitle="Referensi Terpusat HRD Yayasan" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4">
        <div class="bg-blue-50 dark:bg-blue-950/30 border border-blue-200/70 dark:border-blue-900/50 rounded-2xl p-3.5 flex items-start gap-2.5 text-xs">
            <i data-lucide="shield-check" class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5"></i>
            <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                Daftar tipe izin dikelola terpusat di <strong>Portal HRD Yayasan</strong> untuk standarisasi absensi &amp; perhitungan bonus kehadiran.
            </p>
        </div>

        <div class="space-y-2.5">
            @forelse($leaveTypes as $type)
                @php
                    $code = $type->status_code;
                    $label = match($code) {
                        'S' => 'Sakit (S)',
                        'C' => 'Cuti (C)',
                        'H' => 'Hadir (H)',
                        default => 'Izin (I)',
                    };
                @endphp
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $type->name }}</h4>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-700 dark:text-slate-300">{{ $label }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[10px] font-bold">HRD Sync</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 pt-1 text-[10px] font-semibold">
                        <span class="px-2 py-0.5 rounded-md {{ $type->requires_attendance ? 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200' : 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' }}">
                            {{ $type->requires_attendance ? 'Wajib Absen' : 'Bebas Absen' }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md {{ $type->requires_approval ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300' : 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' }}">
                            {{ $type->requires_approval ? 'Perlu Approval' : 'Otomatis Setuju' }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md {{ $type->gets_presence_bonus ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400' }}">
                            {{ $type->gets_presence_bonus ? 'Dapat Bonus' : 'Tanpa Bonus' }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada tipe izin.</div>
            @endforelse
        </div>
    </div>
</x-mobile-layout>
