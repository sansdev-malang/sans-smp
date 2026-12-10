@php
    $canEditEmail = method_exists($user, 'canEditAccountEmail') && $user->canEditAccountEmail();
    $isLinkedEmp = !empty($user->employee_id);
@endphp

<x-mobile-layout :title="'Pengaturan Akun'" :subtitle="$user->email" :backUrl="route('mobile.profile')">
    <div class="p-4 pb-6 space-y-4">

        @if (session('status') === 'profile-updated')
            <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/30 text-[#007a38] dark:text-emerald-300 text-xs font-bold flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>Informasi akun berhasil diperbarui.</span>
            </div>
        @elseif (session('status') === 'password-updated')
            <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/30 text-[#007a38] dark:text-emerald-300 text-xs font-bold flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>Kata sandi berhasil diperbarui.</span>
            </div>
        @elseif (session('status') === 'verification-link-sent')
            <div class="p-3.5 rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-900 text-sky-700 dark:text-sky-300 text-xs font-bold flex items-center gap-2">
                <i data-lucide="mail-check" class="w-4 h-4 shrink-0"></i>
                <span>Tautan verifikasi baru telah dikirim ke email Anda.</span>
            </div>
        @endif

        <!-- INFORMASI AKUN -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $canEditEmail ? 'user-cog' : 'user-check' }}" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Informasi Akun</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                        {{ $canEditEmail ? 'Kelola email login & informasi akun' : 'Identitas akun yang terdaftar di sistem' }}
                    </p>
                </div>
            </div>

            @if($canEditEmail)
                <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

                <form method="POST" action="{{ route('profile.update') }}"
                      x-data="{ saving: false }" @submit="saving = true"
                      class="space-y-3.5 text-xs">
                    @csrf
                    @method('PATCH')

                    <div class="space-y-1.5">
                        <label for="acc-name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                            Nama Lengkap @unless($isLinkedEmp)<span class="text-rose-500">*</span>@endunless
                        </label>
                        @if($isLinkedEmp)
                            <div class="px-3.5 py-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-slate-700 dark:text-zinc-200 font-bold">
                                {{ $user->name }}
                            </div>
                            <p class="text-[11px] text-slate-400 dark:text-zinc-500">Nama akun disinkronkan otomatis dari data profil pegawai.</p>
                        @else
                            <input id="acc-name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        @endif
                        @error('name') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="acc-email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <input id="acc-email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        @error('email') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror

                        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                            <div class="mt-2 p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-[11px] text-amber-800 dark:text-amber-300">
                                Email Anda belum terverifikasi.
                                <button form="send-verification" class="underline font-extrabold ml-1">Kirim ulang tautan verifikasi</button>
                            </div>
                        @endif
                    </div>

                    <button type="submit" :disabled="saving"
                            class="w-full h-11 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm disabled:opacity-60 active:scale-[0.99] transition-all">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="saving" x-cloak></i>
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                    </button>
                </form>
            @else
                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 divide-y divide-slate-200/70 dark:divide-zinc-800 text-xs">
                    <div class="px-3.5 py-3 flex flex-col gap-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Nama Lengkap</span>
                        <span class="font-bold text-slate-800 dark:text-zinc-100">{{ $user->name }}</span>
                    </div>
                    <div class="px-3.5 py-3 flex flex-col gap-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Alamat Email</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-zinc-100 break-all">{{ $user->email }}</span>
                    </div>
                    <div class="px-3.5 py-3 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Peran Akun</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 font-bold text-[11px]">
                            {{ $user->getRoleDisplayName() }}
                        </span>
                    </div>
                </div>

                <div class="flex items-start gap-2 rounded-2xl bg-slate-50 dark:bg-zinc-950/70 border border-slate-200/60 dark:border-zinc-800 px-3 py-2.5 text-[11px] text-slate-500 dark:text-zinc-400 leading-relaxed">
                    <i data-lucide="info" class="w-3.5 h-3.5 text-[#009846] shrink-0 mt-0.5"></i>
                    <span>Nama lengkap dan alamat email hanya dapat diubah oleh Admin Unit atau Super Admin.</span>
                </div>
            @endif
        </section>

        <!-- KEAMANAN KATA SANDI -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="key-round" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Keamanan Kata Sandi</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">Gunakan kata sandi yang kuat untuk menjaga akun</p>
                </div>
            </div>

            <form method="POST" action="{{ route('password.update') }}"
                  x-data="{ s1: false, s2: false, s3: false, savingPw: false }" @submit="savingPw = true"
                  class="space-y-3.5 text-xs">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                    <label for="mob_current_pw" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <input id="mob_current_pw" :type="s1 ? 'text' : 'password'" name="current_password" required autocomplete="current-password" placeholder="Masukkan kata sandi saat ini"
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        <button type="button" @click="s1 = !s1" class="absolute inset-y-0 right-0 px-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200 flex items-center" aria-label="Tampilkan kata sandi">
                            <svg x-show="!s1" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="s1" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                    @error('current_password', 'updatePassword') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="mob_new_pw" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="mob_new_pw" :type="s2 ? 'text' : 'password'" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter"
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        <button type="button" @click="s2 = !s2" class="absolute inset-y-0 right-0 px-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200 flex items-center" aria-label="Tampilkan kata sandi">
                            <svg x-show="!s2" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="s2" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                    @error('password', 'updatePassword') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="mob_conf_pw" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="mob_conf_pw" :type="s3 ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi kata sandi baru"
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        <button type="button" @click="s3 = !s3" class="absolute inset-y-0 right-0 px-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200 flex items-center" aria-label="Tampilkan kata sandi">
                            <svg x-show="!s3" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="s3" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                    @error('password_confirmation', 'updatePassword') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <button type="submit" :disabled="savingPw"
                        class="w-full h-11 rounded-2xl {{ $canEditEmail ? 'bg-slate-900 dark:bg-[#009846] hover:bg-slate-800 dark:hover:bg-emerald-700' : 'bg-[#009846] hover:bg-emerald-700' }} text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm disabled:opacity-60 active:scale-[0.99] transition-all">
                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="savingPw" x-cloak></i>
                    <span x-text="savingPw ? 'Memperbarui...' : 'Perbarui Kata Sandi'">Perbarui Kata Sandi</span>
                </button>
            </form>
        </section>

        <!-- INFORMASI SESI -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 text-xs space-y-2 shadow-sm">
            @if($canEditEmail)
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-bold">Peran Akun</span>
                    <span class="font-bold text-slate-700 dark:text-zinc-200">{{ $user->getRoleDisplayName() }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between">
                <span class="text-slate-400 font-bold">IP Klien</span>
                <span class="font-mono font-bold text-slate-700 dark:text-zinc-200">{{ request()->ip() }}</span>
            </div>
        </section>
    </div>

    @if (session('status') === 'profile-updated')
        <script>document.addEventListener('DOMContentLoaded', () => window.showMobileToast?.('Berhasil!', 'Informasi akun berhasil diperbarui.', 'success'));</script>
    @elseif (session('status') === 'password-updated')
        <script>document.addEventListener('DOMContentLoaded', () => window.showMobileToast?.('Berhasil!', 'Kata sandi berhasil diperbarui.', 'success'));</script>
    @elseif (session('status') === 'verification-link-sent')
        <script>document.addEventListener('DOMContentLoaded', () => window.showMobileToast?.('Info', 'Tautan verifikasi baru telah dikirim ke email Anda.', 'info'));</script>
    @endif
</x-mobile-layout>
