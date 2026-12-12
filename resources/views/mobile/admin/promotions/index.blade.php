<x-mobile-layout :title="'Kenaikan & Kelulusan'" :subtitle="$sourceYear?->name ?? 'Pemetaan Rombel'">
    <div class="p-4 space-y-4">

        <!-- MODE CARD -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Kenaikan Kelas & Kelulusan</span>
            <p class="text-base font-extrabold">T.A Sumber: {{ $sourceYear?->name ?? '-' }}</p>
            <p class="text-[11px] text-emerald-100/90">Pilih rombel sumber di bawah untuk memindahkan atau meluluskan siswa.</p>
        </section>

        <!-- SOURCE CLASSROOM PICKER -->
        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
            <label class="text-[11px] font-extrabold uppercase text-slate-400 block">1. Pilih Rombel Sumber</label>
            <select id="m-promo-source-cls" onchange="loadPromoStudents()" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="">-- Pilih Rombel --</option>
                @foreach($sourceClassrooms as $cls)
                    <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->students_count ?? $cls->students()->where('status', 'aktif')->count() }} siswa)</option>
                @endforeach
            </select>

            <label class="text-[11px] font-extrabold uppercase text-slate-400 block">2. Pilih Rombel Tujuan (Untuk Kenaikan)</label>
            <select id="m-promo-target-cls" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="">-- Pilih Rombel Tujuan --</option>
                @foreach($allClassrooms as $cls)
                    <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name ?? '' }})</option>
                @endforeach
            </select>

            <div class="grid grid-cols-2 gap-2 pt-1">
                <button type="button" onclick="executeMobilePromote('promote')" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Proses Naik Kelas</button>
                <button type="button" onclick="executeMobilePromote('graduate')" class="h-11 rounded-2xl bg-amber-500 text-white text-xs font-extrabold">Proses Lulus / Alumni</button>
            </div>
        </div>

        <!-- STUDENT CHECKLIST -->
        <div id="m-promo-students" class="space-y-2">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center text-slate-400 text-xs">
                Pilih rombel sumber terlebih dahulu untuk memuat daftar siswa.
            </div>
        </div>
    </div>

    <script>
        async function loadPromoStudents() {
            const clsId = document.getElementById('m-promo-source-cls').value;
            const box = document.getElementById('m-promo-students');
            if (!clsId) return;
            box.innerHTML = '<div class="p-6 text-center text-xs text-slate-400">Memuat data siswa...</div>';
            const res = await fetch(`{{ route('promotions.students') }}?classroom_id=${clsId}`);
            const data = await res.json();
            const students = data.students || [];
            if (students.length === 0) {
                box.innerHTML = '<div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center text-xs text-slate-400">Tidak ada siswa aktif di rombel ini.</div>';
                return;
            }
            box.innerHTML = students.map(s => `
                <label class="flex items-center gap-3 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 cursor-pointer">
                    <input type="checkbox" value="${s.id}" checked class="m-promo-cb w-5 h-5 rounded border-slate-300 dark:border-zinc-700 dark:bg-zinc-900 text-[#009846]">
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-extrabold text-slate-900 dark:text-white truncate">${s.full_name}</span>
                        <span class="block text-[10px] text-slate-400">NIS ${s.nis || '-'}</span>
                    </span>
                </label>
            `).join('');
        }

        async function executeMobilePromote(mode) {
            const ids = Array.from(document.querySelectorAll('.m-promo-cb:checked')).map(el => el.value);
            if (ids.length === 0) {
                window.showMobileToast('Perhatian', 'Pilih minimal 1 siswa.', 'error');
                return;
            }
            const url = mode === 'graduate' ? "{{ route('promotions.graduate') }}" : "{{ route('promotions.process') }}";
            const payload = mode === 'graduate'
                ? { student_ids: ids }
                : { student_ids: ids, target_classroom_id: document.getElementById('m-promo-target-cls').value };
            if (mode === 'promote' && !payload.target_classroom_id) {
                window.showMobileToast('Perhatian', 'Pilih rombel tujuan terlebih dahulu.', 'error');
                return;
            }
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            window.showMobileToast(data.success ? 'Berhasil' : 'Gagal', data.message || 'Proses selesai', data.success ? 'success' : 'error');
            if (data.success) loadPromoStudents();
        }
    </script>
</x-mobile-layout>
