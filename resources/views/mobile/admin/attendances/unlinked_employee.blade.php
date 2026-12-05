<x-mobile-layout :title="'Akun Belum Terhubung'" :subtitle="auth()->user()->name">
    <div class="p-4">
        <div class="bg-white dark:bg-zinc-900 border border-amber-200 dark:border-amber-900/50 rounded-3xl p-6 text-center space-y-3 shadow-2xs">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 flex items-center justify-center mx-auto">
                <i data-lucide="link-2-off" class="w-7 h-7"></i>
            </div>
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Akun Belum Ditautkan ke Data Pegawai</h2>
            <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
                Silakan hubungi Admin SMP atau Admin HRD untuk menghubungkan akun Anda agar data absensi dan jadwal kerja dapat tampil.
            </p>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center h-10 px-5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</x-mobile-layout>
