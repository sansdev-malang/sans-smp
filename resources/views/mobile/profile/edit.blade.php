<x-mobile-layout :title="'Pengaturan Akun'" :subtitle="$user->email" :backUrl="route('mobile.profile')">
    <div class="p-4 space-y-4">
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
            @include('profile.partials.update-password-form')
        </section>

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <a href="{{ route('ui-mode.switch', 'desktop') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                <span class="flex items-center gap-3"><i data-lucide="monitor" class="w-4 h-4 text-[#009846]"></i> Buka Tampilan Desktop</span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600">
                    <span class="flex items-center gap-3"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar Aplikasi</span>
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
            </form>
        </section>
    </div>
</x-mobile-layout>
