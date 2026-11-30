@if($pickups->isEmpty())
    <div class="rounded-3xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 sm:p-12 text-center shadow-xs">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-3">
            <i data-lucide="car" class="w-7 h-7"></i>
        </div>
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Belum Ada Antrean Penjemputan</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto mt-1">
            Belum ada permohonan penjemputan yang diajukan wali murid untuk tanggal {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }}.
        </p>
        <div class="mt-4">
            <button type="button" @click="isAddModalOpen = true"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-transform active:scale-95">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Catat Penjemputan Manual di Gerbang</span>
            </button>
        </div>
    </div>
@else
    <!-- DESKTOP TABLE VIEW -->
    <div class="hidden md:block overflow-hidden rounded-3xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
        <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
            <thead class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3.5 w-14 text-center">Waktu</th>
                    <th class="px-4 py-3.5">Siswa & Rombel</th>
                    <th class="px-4 py-3.5">Metode & Penjemput</th>
                    <th class="px-4 py-3.5">Catatan Khusus</th>
                    <th class="px-4 py-3.5 text-center">Status</th>
                    <th class="px-4 py-3.5 text-right w-48">Aksi Cepat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @foreach($pickups as $p)
                    <tr class="transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/40 {{ $p->status === 'called' ? 'bg-amber-50/40 dark:bg-amber-950/20' : '' }}">
                        <!-- 1. Waktu Batas Jam -->
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <span class="inline-flex flex-col items-center">
                                <span class="font-bold text-xs text-slate-900 dark:text-slate-100">
                                    {{ $p->pickup_time_limit ?? '-' }}
                                </span>
                                <span class="text-[10px] text-slate-400">
                                    {{ $p->created_at ? $p->created_at->format('H:i') : '' }}
                                </span>
                            </span>
                        </td>

                        <!-- 2. Siswa & Rombel -->
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-linear-to-tr from-emerald-500 to-teal-600 text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-xs">
                                    {{ strtoupper(substr($p->student_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 dark:text-slate-100 truncate text-xs sm:text-sm">
                                        {{ $p->student_name }}
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-semibold border border-emerald-500/20">
                                            {{ $p->classroom }}
                                        </span>
                                        <span>&bull;</span>
                                        <span>NIS: {{ $p->nis }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- 3. Metode & Penjemput -->
                        <td class="px-4 py-3.5">
                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5">
                                    @if($p->pickup_method === 'ojol')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-green-500/15 text-green-700 dark:text-green-300 border border-green-500/25">
                                            <i data-lucide="smartphone" class="w-3 h-3"></i>
                                            <span>Ojek Online</span>
                                        </span>
                                    @elseif($p->pickup_method === 'shuttle')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                            <i data-lucide="bus" class="w-3 h-3"></i>
                                            <span>Antar Jemput</span>
                                        </span>
                                    @elseif($p->pickup_method === 'other')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-purple-500/15 text-purple-700 dark:text-purple-300 border border-purple-500/25">
                                            <i data-lucide="users" class="w-3 h-3"></i>
                                            <span>Lainnya</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/25">
                                            <i data-lucide="user-check" class="w-3 h-3"></i>
                                            <span>Dijemput Sendiri</span>
                                        </span>
                                    @endif

                                    @if($p->vehicle_plate)
                                        <span class="px-2 py-0.5 rounded-md bg-slate-900 text-slate-50 dark:bg-slate-800 dark:text-slate-100 font-mono text-[10px] tracking-wider font-extrabold border border-slate-700 shadow-xs">
                                            {{ $p->vehicle_plate }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-[11px] text-slate-700 dark:text-slate-300 font-medium">
                                    {{ $p->picker_name ?? $p->parent_name ?? 'Wali Murid' }}
                                </div>
                            </div>
                        </td>

                        <!-- 4. Catatan Khusus -->
                        <td class="px-4 py-3.5 max-w-xs">
                            @if($p->notes)
                                <p class="text-[11px] text-slate-600 dark:text-slate-400 italic line-clamp-2">
                                    "{{ $p->notes }}"
                                </p>
                            @else
                                <span class="text-slate-400 text-[11px]">-</span>
                            @endif
                        </td>

                        <!-- 5. Status -->
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            @if($p->status === 'called')
                                <div class="inline-flex flex-col items-center gap-0.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30 animate-pulse">
                                        <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
                                        <span>Dipanggil ({{ $p->call_count }}x)</span>
                                    </span>
                                    <span class="text-[9.5px] text-amber-600 dark:text-amber-400">
                                        {{ $p->called_at ? $p->called_at->format('H:i') : '' }} WIB
                                    </span>
                                </div>
                            @elseif($p->status === 'completed')
                                <div class="inline-flex flex-col items-center gap-0.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        <span>Selesai Dijemput</span>
                                    </span>
                                    <span class="text-[9.5px] text-slate-400">
                                        {{ $p->completed_at ? $p->completed_at->format('H:i') : '' }} WIB
                                    </span>
                                </div>
                            @elseif($p->status === 'cancelled')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                    Dibatalkan
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/25">
                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                    <span>Menunggu</span>
                                </span>
                            @endif
                        </td>

                        <!-- 6. Aksi Cepat & Opsi Koreksi (1-Klik Tanpa Scan Barcode) -->
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($p->status !== 'completed' && $p->status !== 'cancelled')
                                    <!-- TOMBOL PANGGIL SPEAKER -->
                                    <button type="button" @click="callStudent({{ $p->id }})"
                                        title="Panggil siswa melalui pengeras suara speaker"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs transition-all active:scale-95 cursor-pointer">
                                        <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
                                        <span>{{ $p->status === 'called' ? 'Panggil Ulang' : 'PANGGIL' }}</span>
                                    </button>

                                    <!-- TOMBOL SELESAI MANUAL 1-KLIK -->
                                    <button type="button" @click="completePickup({{ $p->id }}, '{{ addslashes($p->student_name) }}')"
                                        title="Konfirmasi siswa telah pulang bersama penjemput"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-all active:scale-95 cursor-pointer">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        <span>Selesai</span>
                                    </button>

                                    @if($p->status === 'called')
                                        <!-- TOMBOL RESET JIKA SALAH PENCET PANGGIL -->
                                        <button type="button" @click="resetStatus({{ $p->id }}, 'pending', '{{ addslashes($p->student_name) }}')"
                                            title="Salah Panggil? Kembalikan status ke Menunggu"
                                            class="p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif
                                @elseif($p->status === 'completed')
                                    <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                        <i data-lucide="check-check" class="w-3.5 h-3.5 text-emerald-500"></i>
                                        <span>{{ $p->confirmed_by ?? 'Terkonfirmasi' }}</span>
                                    </span>

                                    <!-- TOMBOL BATAL SELESAI (KOREKSI JIKA SALAH KLIK SELESAI) -->
                                    <button type="button" @click="resetStatus({{ $p->id }}, 'pending', '{{ addslashes($p->student_name) }}')"
                                        title="Salah klik selesai? Kembalikan ke antrean menunggu"
                                        class="p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-rose-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endif

                                <!-- TOMBOL EDIT DATA PENJEMPUTAN -->
                                <button type="button" @click="openEdit({{ json_encode($p) }})"
                                    title="Ubah data penjemput / nopol / jam / catatan"
                                    class="p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>

                                @if($p->status !== 'cancelled')
                                    <!-- TOMBOL BATALKAN PERMOHONAN -->
                                    <button type="button" @click="cancelPickup({{ $p->id }}, '{{ addslashes($p->student_name) }}')"
                                        title="Batalkan penjemputan"
                                        class="p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- MOBILE & TABLET CARD VIEW (Touch-friendly untuk petugas di gerbang) -->
    <div class="md:hidden space-y-2.5">
        @foreach($pickups as $p)
            <div class="p-4 rounded-2xl border bg-white dark:bg-slate-900 shadow-xs space-y-3 transition-all
                {{ $p->status === 'called' ? 'border-amber-500/50 bg-amber-50/20 dark:bg-amber-950/20 ring-2 ring-amber-500/20' : 'border-slate-200/80 dark:border-slate-800' }}">
                
                <!-- Card Header: Jam & Status -->
                <div class="flex items-center justify-between text-xs">
                    <span class="inline-flex items-center gap-1 text-slate-500 font-semibold text-[11px]">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                        <span>Batas: {{ $p->pickup_time_limit ?? '-' }} WIB</span>
                    </span>

                    @if($p->status === 'called')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30 animate-pulse">
                            <i data-lucide="volume-2" class="w-3 h-3"></i>
                            <span>Dipanggil ({{ $p->call_count }}x)</span>
                        </span>
                    @elseif($p->status === 'completed')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                            <i data-lucide="check" class="w-3 h-3"></i>
                            <span>Selesai</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300">
                            Menunggu
                        </span>
                    @endif
                </div>

                <!-- Info Siswa & Penjemput -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-linear-to-tr from-emerald-500 to-teal-600 text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
                        {{ strtoupper(substr($p->student_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="font-bold text-slate-900 dark:text-slate-100 text-sm truncate">
                            {{ $p->student_name }}
                        </h4>
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $p->classroom }}</span>
                            <span>&bull;</span>
                            <span>NIS {{ $p->nis }}</span>
                        </div>

                        <!-- Penjemput info -->
                        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="font-medium text-slate-700 dark:text-slate-300">
                                {{ $p->picker_name ?? $p->parent_name }}
                            </span>
                            @if($p->vehicle_plate)
                                <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white dark:bg-slate-800 font-mono text-[10px] font-bold">
                                    {{ $p->vehicle_plate }}
                                </span>
                            @endif
                        </div>

                        @if($p->notes)
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400 italic">
                                "{{ $p->notes }}"
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Mobile Action Buttons -->
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    @if($p->status !== 'completed' && $p->status !== 'cancelled')
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="callStudent({{ $p->id }})"
                                class="flex items-center justify-center gap-1.5 py-2.5 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs active:scale-95">
                                <i data-lucide="volume-2" class="w-4 h-4"></i>
                                <span>{{ $p->status === 'called' ? 'PANGGIL ULANG' : 'PANGGIL' }}</span>
                            </button>

                            <button type="button" @click="completePickup({{ $p->id }}, '{{ addslashes($p->student_name) }}')"
                                class="flex items-center justify-center gap-1.5 py-2.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs active:scale-95">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span>SELESAI</span>
                            </button>
                        </div>
                    @endif

                    <!-- Auxiliary Action Buttons (Koreksi / Edit / Reset) -->
                    <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                        <div class="flex items-center gap-1.5">
                            @if($p->status === 'called')
                                <button type="button" @click="resetStatus({{ $p->id }}, 'pending', '{{ addslashes($p->student_name) }}')"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600 hover:underline">
                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                    <span>Reset ke Menunggu</span>
                                </button>
                            @elseif($p->status === 'completed')
                                <button type="button" @click="resetStatus({{ $p->id }}, 'pending', '{{ addslashes($p->student_name) }}')"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:underline">
                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                    <span>Batal Selesai (Reset)</span>
                                </button>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 ml-auto">
                            <button type="button" @click="openEdit({{ json_encode($p) }})"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 hover:underline">
                                <i data-lucide="edit-3" class="w-3 h-3"></i>
                                <span>Edit</span>
                            </button>

                            @if($p->status !== 'cancelled')
                                <button type="button" @click="cancelPickup({{ $p->id }}, '{{ addslashes($p->student_name) }}')"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:underline">
                                    <i data-lucide="x" class="w-3 h-3"></i>
                                    <span>Batalkan</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
