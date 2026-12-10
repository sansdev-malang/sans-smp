<x-mobile-layout title="Pengaturan Sistem" subtitle="Identitas Unit & Integrasi API" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" x-data="{
        tab: 'general',
        submitting: false,
        raporMsg: '',
        raporOk: false,
        testingRapor: false,
        spmbMsg: '',
        spmbOk: false,
        testingSpmb: false,
        logoPreview: @js(setting('app_logo') ? asset('storage/' . setting('app_logo')) : ''),
        logoName: '',
        faviconPreview: @js(setting('app_favicon') ? asset('storage/' . setting('app_favicon')) : ''),
        faviconName: '',
        pickBrandImage(e, kind) {
            const f = e.target.files?.[0];
            if (!f) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                if (kind === 'logo') { this.logoPreview = ev.target.result; this.logoName = f.name; }
                else { this.faviconPreview = ev.target.result; this.faviconName = f.name; }
            };
            reader.readAsDataURL(f);
        },
        async testRapor() {
            this.testingRapor = true; this.raporMsg = '';
            try {
                const res = await fetch('{{ route('settings.test-rapor') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        rapor_url: document.getElementById('m_rapor_url')?.value || '',
                        rapor_sso_secret: document.getElementById('m_rapor_sso_secret')?.value || '',
                        rapor_db_name: document.getElementById('m_rapor_db_name')?.value || ''
                    })
                });
                const d = await res.json();
                this.raporOk = !!d.success;
                this.raporMsg = d.message || (d.success ? 'Koneksi E-Rapor berhasil.' : 'Koneksi gagal.');
            } catch (e) {
                this.raporOk = false;
                this.raporMsg = e.message || 'Gagal menghubungi server.';
            } finally { this.testingRapor = false; }
        },
        async testSpmb() {
            this.testingSpmb = true; this.spmbMsg = '';
            try {
                const res = await fetch('{{ route('spmb.test-connection') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const d = await res.json();
                this.spmbOk = !!d.success;
                this.spmbMsg = d.message || (d.success ? 'Koneksi SPMB berhasil.' : 'Koneksi gagal.');
            } catch (e) {
                this.spmbOk = false;
                this.spmbMsg = e.message || 'Gagal menghubungi server.';
            } finally { this.testingSpmb = false; }
        }
    }">

        {{-- Mode Tabs --}}
        <div class="grid grid-cols-2 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold">
            <button type="button" @click="tab = 'general'"
                :class="tab === 'general' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                class="h-10 rounded-xl transition cursor-pointer">Identitas Unit</button>
            <button type="button" @click="tab = 'integrations'"
                :class="tab === 'integrations' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                class="h-10 rounded-xl transition cursor-pointer">Integrasi API</button>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-4 text-xs">
            @csrf

            @if ($errors->any())
                <div class="p-3.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 rounded-2xl text-rose-700 dark:text-rose-300 space-y-1">
                    <p class="font-extrabold">Kesalahan validasi:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- General Settings --}}
            <div x-show="tab === 'general'" class="space-y-3.5">
                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                        <span class="w-7 h-7 rounded-xl bg-[#009846]/12 text-[#009846] flex items-center justify-center"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></span>
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">Identitas Aplikasi &amp; Sekolah</h3>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nama Aplikasi <span class="text-rose-500">*</span></label>
                        <input type="text" name="app_name" value="{{ old('app_name', setting('app_name', 'SAANS SMP')) }}" required
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-white font-semibold focus:outline-none focus:border-[#009846]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nama Unit / Sekolah <span class="text-rose-500">*</span></label>
                        <input type="text" name="unit_name" value="{{ old('unit_name', setting('unit_name', 'SMP Islam Anak Saleh Malang')) }}" required
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-white font-semibold focus:outline-none focus:border-[#009846]">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Email Sistem</label>
                            <input type="email" name="app_email" value="{{ old('app_email', setting('app_email', 'admin@sans.dev')) }}"
                                   class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-white font-mono focus:outline-none focus:border-[#009846]">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Telepon / WA</label>
                            <input type="text" name="app_phone" value="{{ old('app_phone', setting('app_phone', '+62 812-3456-7890')) }}"
                                   class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Alamat Lengkap</label>
                        <textarea name="app_address" rows="2"
                                  class="w-full p-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">{{ old('app_address', setting('app_address', '')) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Teks Copyright</label>
                        <input type="text" name="app_copyright" value="{{ old('app_copyright', setting('app_copyright', '© ' . date('Y') . ' SAANS SMP')) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                </section>

                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3.5 shadow-2xs">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                        <span class="w-7 h-7 rounded-xl bg-[#009846]/12 text-[#009846] flex items-center justify-center"><i data-lucide="image" class="w-3.5 h-3.5"></i></span>
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">Logo &amp; Favicon</h3>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Logo Aplikasi</label>
                        <label for="mob_set_logo"
                               :class="logoName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                               class="flex items-center gap-3 p-3 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                            <div class="w-12 h-12 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 flex items-center justify-center overflow-hidden shrink-0">
                                <img x-show="logoPreview" :src="logoPreview" alt="Logo" class="w-full h-full object-contain p-1">
                                <i x-show="!logoPreview" data-lucide="image-plus" class="w-5 h-5 text-[#009846]"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="logoName || 'Ketuk untuk unggah logo aplikasi'"></p>
                                <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="logoName ? 'Siap disimpan saat tekan Simpan Pengaturan' : 'PNG, JPG, WEBP atau SVG'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="logoName || logoPreview ? 'Ganti' : 'Pilih'"></span>
                        </label>
                        <input id="mob_set_logo" type="file" name="app_logo" accept="image/*" @change="pickBrandImage($event, 'logo')" class="sr-only">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Ikon Favicon</label>
                        <label for="mob_set_favicon"
                               :class="faviconName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                               class="flex items-center gap-3 p-3 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                            <div class="w-12 h-12 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 flex items-center justify-center overflow-hidden shrink-0">
                                <img x-show="faviconPreview" :src="faviconPreview" alt="Favicon" class="w-8 h-8 object-contain">
                                <i x-show="!faviconPreview" data-lucide="sparkles" class="w-5 h-5 text-[#009846]"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="faviconName || 'Ketuk untuk pilih ikon favicon'"></p>
                                <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="faviconName ? 'Siap disimpan saat tekan Simpan Pengaturan' : 'PNG atau ICO (Disarankan persegi 1:1)'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="faviconName || faviconPreview ? 'Ganti' : 'Pilih'"></span>
                        </label>
                        <input id="mob_set_favicon" type="file" name="app_favicon" accept="image/*,.ico" @change="pickBrandImage($event, 'favicon')" class="sr-only">
                    </div>
                </section>
            </div>

            {{-- Integrations --}}
            <div x-show="tab === 'integrations'" x-cloak class="space-y-3.5">
                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                        <span class="w-7 h-7 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] flex items-center justify-center"><i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i></span>
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">E-Rapor Terpusat</h3>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">URL E-Rapor</label>
                        <input type="url" id="m_rapor_url" name="rapor_url" value="{{ old('rapor_url', setting('rapor_url', env('SANS_RAPOR_URL', 'http://sans-rapor.test'))) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">SSO Secret</label>
                        <input type="text" id="m_rapor_sso_secret" name="rapor_sso_secret" value="{{ old('rapor_sso_secret', setting('rapor_sso_secret', env('SSO_SECRET_KEY', 'sans_rapor_secret_sso_key_2026'))) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Database E-Rapor</label>
                        <input type="text" id="m_rapor_db_name" name="rapor_db_name" value="{{ old('rapor_db_name', setting('rapor_db_name', env('DB_RAPOR_DATABASE', 'sans-rapor'))) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <button type="button" @click="testRapor()" :disabled="testingRapor"
                            class="w-full h-10 px-4 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold inline-flex items-center justify-center gap-2 active:scale-[0.99] transition cursor-pointer disabled:opacity-60">
                        <i data-lucide="plug-zap" class="w-4 h-4"></i>
                        <span x-text="testingRapor ? 'Menguji Koneksi...' : 'Tes Koneksi E-Rapor'">Tes Koneksi E-Rapor</span>
                    </button>
                    <div x-show="raporMsg" x-cloak
                         :class="raporOk ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 text-[#009846] dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 text-rose-700 dark:text-rose-300'"
                         class="p-2.5 rounded-xl border text-[11px] font-bold" x-text="raporMsg"></div>
                </section>

                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                        <span class="w-7 h-7 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 flex items-center justify-center"><i data-lucide="server" class="w-3.5 h-3.5"></i></span>
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">API HRD Pusat</h3>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">URL Aplikasi HRD</label>
                        <input type="url" name="hrd_api_url" value="{{ old('hrd_api_url', setting('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'))) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Token API HRD</label>
                        <input type="text" name="hrd_api_token" value="{{ old('hrd_api_token', setting('hrd_api_token', config('app.hrd_api_token'))) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                </section>

                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                        <span class="w-7 h-7 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 flex items-center justify-center"><i data-lucide="user-plus" class="w-3.5 h-3.5"></i></span>
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">API SPMB</h3>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">URL Aplikasi SPMB</label>
                        <input type="url" name="spmb_api_url" value="{{ old('spmb_api_url', setting('spmb_api_url', 'http://sans-spmb.test')) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Token API SPMB</label>
                        <input type="text" name="spmb_api_token" value="{{ old('spmb_api_token', setting('spmb_api_token')) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Webhook Secret</label>
                        <input type="text" name="spmb_webhook_secret" value="{{ old('spmb_webhook_secret', setting('spmb_webhook_secret')) }}"
                               class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 font-mono text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    </div>
                    <button type="button" @click="testSpmb()" :disabled="testingSpmb"
                            class="w-full h-10 px-4 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold inline-flex items-center justify-center gap-2 active:scale-[0.99] transition cursor-pointer disabled:opacity-60">
                        <i data-lucide="plug-zap" class="w-4 h-4"></i>
                        <span x-text="testingSpmb ? 'Menguji Koneksi...' : 'Tes Koneksi SPMB'">Tes Koneksi SPMB</span>
                    </button>
                    <div x-show="spmbMsg" x-cloak
                         :class="spmbOk ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 text-[#009846] dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 text-rose-700 dark:text-rose-300'"
                         class="p-2.5 rounded-xl border text-[11px] font-bold" x-text="spmbMsg"></div>
                </section>
            </div>

            <button type="submit" :disabled="submitting"
                    :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                    class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-lg shadow-[#009846]/20 inline-flex items-center justify-center gap-2 transition cursor-pointer">
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengaturan'">Simpan Pengaturan</span>
            </button>
        </form>
    </div>
</x-mobile-layout>
