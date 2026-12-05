<x-mobile-layout title="Pengaturan Sistem" subtitle="Identitas Unit & Integrasi API" :backUrl="route('mobile.menu')">
    <div class="space-y-3.5" x-data="{ tab: 'general', raporMsg: '', spmbMsg: '' }">

        {{-- Mode Tabs --}}
        <div class="grid grid-cols-2 gap-1 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800">
            <button type="button" @click="tab = 'general'"
                :class="tab === 'general' ? 'bg-white dark:bg-slate-800 text-[#009846] font-bold shadow-xs' : 'text-slate-500'"
                class="py-2 rounded-lg text-xs cursor-pointer">Identitas</button>
            <button type="button" @click="tab = 'integrations'"
                :class="tab === 'integrations' ? 'bg-white dark:bg-slate-800 text-[#009846] font-bold shadow-xs' : 'text-slate-500'"
                class="py-2 rounded-lg text-xs cursor-pointer">Integrasi API</button>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
            @csrf

            @if ($errors->any())
                <div class="p-3 bg-rose-50 border border-rose-200 rounded-2xl text-rose-700 space-y-1">
                    <p class="font-bold">Kesalahan validasi:</p>
                    <ul class="list-disc pl-4">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- General Settings --}}
            <div x-show="tab === 'general'" class="space-y-3">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 space-y-3 shadow-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Aplikasi *</label>
                        <input type="text" name="app_name" value="{{ old('app_name', setting('app_name', 'SAANS SMP')) }}" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Unit / Sekolah *</label>
                        <input type="text" name="unit_name" value="{{ old('unit_name', setting('unit_name', 'SMP Islam Anak Saleh Malang')) }}" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Email Sistem</label>
                            <input type="email" name="app_email" value="{{ old('app_email', setting('app_email', 'admin@sans.dev')) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Telepon / WA</label>
                            <input type="text" name="app_phone" value="{{ old('app_phone', setting('app_phone', '+62 812-3456-7890')) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Alamat</label>
                        <textarea name="app_address" rows="2" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">{{ old('app_address', setting('app_address', '')) }}</textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Copyright</label>
                        <input type="text" name="app_copyright" value="{{ old('app_copyright', setting('app_copyright', '© ' . date('Y') . ' SAANS SMP')) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 space-y-3 shadow-xs">
                    <h4 class="font-bold text-slate-900 dark:text-white">Logo &amp; Favicon</h4>
                    <div class="flex items-center gap-3">
                        @if(setting('app_logo'))
                            <img src="{{ asset('storage/' . setting('app_logo')) }}" alt="Logo" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                        @endif
                        <div class="flex-1">
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Logo Aplikasi</label>
                            <input type="file" name="app_logo" accept="image/*" class="w-full text-[11px] text-slate-500">
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        @if(setting('app_favicon'))
                            <img src="{{ asset('storage/' . setting('app_favicon')) }}" alt="Favicon" class="w-10 h-10 rounded-lg object-contain border border-slate-200 shrink-0">
                        @endif
                        <div class="flex-1">
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Ikon Favicon</label>
                            <input type="file" name="app_favicon" accept="image/*,.ico" class="w-full text-[11px] text-slate-500">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Integrations --}}
            <div x-show="tab === 'integrations'" x-cloak class="space-y-3">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 space-y-2.5 shadow-xs">
                    <h4 class="font-bold text-slate-900 dark:text-white">E-Rapor Terpusat</h4>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">URL E-Rapor</label>
                        <input type="url" id="m_rapor_url" name="rapor_url" value="{{ old('rapor_url', setting('rapor_url', env('SANS_RAPOR_URL', 'http://sans-rapor.test'))) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">SSO Secret</label>
                        <input type="text" id="m_rapor_sso_secret" name="rapor_sso_secret" value="{{ old('rapor_sso_secret', setting('rapor_sso_secret', env('SSO_SECRET_KEY', 'sans_rapor_secret_sso_key_2026'))) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Database E-Rapor</label>
                        <input type="text" id="m_rapor_db_name" name="rapor_db_name" value="{{ old('rapor_db_name', setting('rapor_db_name', env('DB_RAPOR_DATABASE', 'sans-rapor'))) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <button type="button" @click="fetch('{{ route('settings.test-rapor') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},body:JSON.stringify({rapor_url:document.getElementById('m_rapor_url').value,rapor_sso_secret:document.getElementById('m_rapor_sso_secret').value,rapor_db_name:document.getElementById('m_rapor_db_name').value})}).then(r=>r.json()).then(d=>{raporMsg=(d.success?'✓ ':'✕ ')+(d.message||'Selesai')}).catch(e=>{raporMsg='✕ '+e.message})"
                        class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#009846] font-bold cursor-pointer">Tes Koneksi E-Rapor</button>
                    <p x-show="raporMsg" class="text-[11px] font-semibold text-slate-700 dark:text-slate-200" x-text="raporMsg"></p>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 space-y-2.5 shadow-xs">
                    <h4 class="font-bold text-slate-900 dark:text-white">API HRD Pusat</h4>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">URL Aplikasi HRD</label>
                        <input type="url" name="hrd_api_url" value="{{ old('hrd_api_url', setting('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'))) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Token API HRD</label>
                        <input type="text" name="hrd_api_token" value="{{ old('hrd_api_token', setting('hrd_api_token', config('app.hrd_api_token'))) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 space-y-2.5 shadow-xs">
                    <h4 class="font-bold text-slate-900 dark:text-white">API SPMB</h4>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">URL Aplikasi SPMB</label>
                        <input type="url" name="spmb_api_url" value="{{ old('spmb_api_url', setting('spmb_api_url', 'http://sans-spmb.test')) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Token API SPMB</label>
                        <input type="text" name="spmb_api_token" value="{{ old('spmb_api_token', setting('spmb_api_token')) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Webhook Secret</label>
                        <input type="text" name="spmb_webhook_secret" value="{{ old('spmb_webhook_secret', setting('spmb_webhook_secret')) }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <button type="button" @click="fetch('{{ route('spmb.test-connection') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}}).then(r=>r.json()).then(d=>{spmbMsg=(d.success?'✓ ':'✕ ')+(d.message||'Selesai')}).catch(e=>{spmbMsg='✕ '+e.message})"
                        class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#009846] font-bold cursor-pointer">Tes Koneksi SPMB</button>
                    <p x-show="spmbMsg" class="text-[11px] font-semibold text-slate-700 dark:text-slate-200" x-text="spmbMsg"></p>
                </div>
            </div>

            <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Pengaturan</span>
            </button>
        </form>
    </div>
</x-mobile-layout>
