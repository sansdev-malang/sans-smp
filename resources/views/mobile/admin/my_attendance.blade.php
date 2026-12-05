@php
    $hadir = $attendances->where('status', 'Present')->count();
    $izin = $attendances->where('status', 'Permit')->count();
    $sakit = $attendances->where('status', 'Sick')->count();
    $alpa = $attendances->where('status', 'Absent')->count();
@endphp
<x-mobile-layout :title="'Absensi Saya'" :subtitle="auth()->user()->name">
    <div class="p-4 space-y-4">
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 grid grid-cols-4 gap-2 text-center shadow-lg shadow-[#009846]/20">
            <div><span class="block text-[10px] text-emerald-100">Hadir</span><span class="text-lg font-extrabold">{{ $hadir }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Izin</span><span class="text-lg font-extrabold">{{ $izin }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Sakit</span><span class="text-lg font-extrabold">{{ $sakit }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Alpa</span><span class="text-lg font-extrabold">{{ $alpa }}</span></div>
        </section>

        <div class="space-y-2.5">
            @forelse($attendances as $att)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ \Carbon\Carbon::parse($att->date)->translatedFormat('d M Y') }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 font-mono mt-0.5">
                            In: {{ $att->clock_in ? substr($att->clock_in, 0, 5) : '-' }} &bull; Out: {{ $att->clock_out ? substr($att->clock_out, 0, 5) : '-' }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-[#009846]/12 text-[#009846] dark:text-emerald-400">
                        {{ $att->status }}
                    </span>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada riwayat absensi.
                </div>
            @endforelse
        </div>
    </div>
</x-mobile-layout>
