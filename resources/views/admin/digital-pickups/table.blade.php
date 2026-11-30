@if($studentList->isEmpty())
    <div class="rounded-3xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 sm:p-12 text-center shadow-xs">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-3">
            <i data-lucide="users" class="w-7 h-7"></i>
        </div>
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Tidak Ada Siswa Ditemukan</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto mt-1">
            Tidak ada data siswa untuk rombel {{ $selectedClassroom?->full_name ?? ($selectedClassroom?->classLevel ? ($selectedClassroom->classLevel->name . ' - ' . $selectedClassroom->name) : $selectedClassroom?->name ?? '') }} dengan filter yang dipilih saat ini.
        </p>
    </div>
@else
    <!-- DESKTOP TABLE VIEW -->
    <div class="hidden md:block overflow-hidden rounded-3xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
        <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
            <thead class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                <tr>
                    <th class="px-3.5 py-3.5 w-12 text-center">No</th>
                    <th class="px-4 py-3.5">Nama Siswa & NIS</th>
                    <th class="px-4 py-3.5 text-center">Status Kepulangan</th>
                    <th class="px-4 py-3.5">Metode & Penjemput</th>
                    <th class="px-4 py-3.5">Batas & Catatan</th>
                    <th class="px-4 py-3.5 text-right w-56">Aksi Cepat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @foreach($studentList as $index => $item)
                    @php
                        $st = $item->student;
                        $p = $item->pickup;
                        $status = $item->status;
                    @endphp
                    <tr class="transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/40 {{ $status === 'called' ? 'bg-amber-50/40 dark:bg-amber-950/20' : ($status === 'completed' ? 'bg-emerald-50/20 dark:bg-emerald-950/10' : '') }}">
                        <!-- 1. No Urut -->
                        <td class="px-3.5 py-3.5 text-center font-bold text-slate-400">
                            {{ $loop->iteration }}
                        </td>

                        <!-- 2. Nama Siswa & NIS -->
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-linear-to-tr {{ $status === 'called' ? 'from-amber-500 to-orange-600 animate-pulse' : ($status === 'completed' ? 'from-emerald-500 to-teal-600' : 'from-slate-600 to-slate-800') }} text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-xs">
                                    {{ strtoupper(substr($st->full_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 dark:text-slate-100 truncate text-xs sm:text-sm">
                                        {{ $st->full_name }}
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span class="font-mono">NIS: {{ $st->nis ?? '-' }}</span>
                                        @if($p && $p->parent_phone)
                                            <span>&bull;</span>
                                            <span>{{ $p->parent_phone }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- 3. Status Kepulangan -->
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            @if($status === 'called')
                                <div class="inline-flex flex-col items-center gap-0.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30 animate-pulse">
                                        <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
                                        <span>Dipanggil ({{ $p->call_count }}x)</span>
                                    </span>
                                    <span class="text-[9.5px] text-amber-600 dark:text-amber-400 font-semibold">
                                        {{ $p->called_at ? $p->called_at->format('H:i') : '' }} WIB
                                    </span>
                                </div>
                            @elseif($status === 'completed')
                                <div class="inline-flex flex-col items-center gap-0.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        <span>Selesai Dijemput</span>
                                    </span>
                                    <span class="text-[9.5px] text-slate-400">
                                        {{ $p->completed_at ? $p->completed_at->format('H:i') : '' }} WIB
                                    </span>
                                </div>
                            @elseif($status === 'pending')
                                <div class="inline-flex flex-col items-center gap-0.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/25">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        <span>Menunggu Penjemput</span>
                                    </span>
                                    <span class="text-[9.5px] text-slate-400">Ada permohonan</span>
                                </div>
                            @elseif($status === 'cancelled')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                    Dibatalkan
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                    Belum Dijemput
                                </span>
                            @endif
                        </td>

                        <!-- 4. Metode & Penjemput -->
                        <td class="px-4 py-3.5">
                            @if($p)
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if($p->pickup_method === 'ojol')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-green-500/15 text-green-700 dark:text-green-300 border border-green-500/25">
                                                <i data-lucide="smartphone" class="w-3 h-3"></i>
                                                <span>Ojek Online</span>
                                            </span>
                                        @elseif($p->pickup_method === 'shuttle')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                                <i data-lucide="bus" class="w-3 h-3"></i>
                                                <span>Antar Jemput</span>
                                            </span>
                                        @elseif($p->pickup_method === 'other')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-purple-500/15 text-purple-700 dark:text-purple-300 border border-purple-500/25">
                                                <i data-lucide="users" class="w-3 h-3"></i>
                                                <span>Lainnya</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/25">
                                                <i data-lucide="user-check" class="w-3 h-3"></i>
                                                <span>Dijemput Sendiri</span>
                                            </span>
                                        @endif

                                        @if($p->vehicle_plate)
                                            <span class="px-1.5 py-0.5 rounded-md bg-slate-900 text-slate-50 dark:bg-slate-800 dark:text-slate-100 font-mono text-[9.5px] tracking-wider font-extrabold border border-slate-700 shadow-xs">
                                                {{ $p->vehicle_plate }}
                                            </span>
                                        @endif
                                    </div>

                                    @if($p->picker_name)
                                        <div class="text-[11px] text-slate-700 dark:text-slate-300 font-medium">
                                            {{ $p->picker_name }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="text-[11px] text-slate-400 italic">
                                    Dijemput Orang Tua (Standar)
                                </span>
                            @endif
                        </td>

                        <!-- 5. Batas Jam & Catatan -->
                        <td class="px-4 py-3.5 max-w-xs">
                            <div class="space-y-0.5">
                                @if($p && $p->pickup_time_limit)
                                    <div class="text-[11px] font-semibold text-slate-800 dark:text-slate-200">
                                        Jam: {{ $p->pickup_time_limit }} WIB
                                    </div>
                                @endif
                                @if($p && $p->notes)
                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 italic line-clamp-2">
                                        "{{ $p->notes }}"
                                    </p>
                                @elseif(!$p || !$p->pickup_time_limit)
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endif
                            </div>
                        </td>

                        <!-- 6. Aksi Cepat 1-Klik (Tinggal Klik Tanpa Perlu Tambah) -->
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($status !== 'completed' && $status !== 'cancelled')
                                    <!-- TOMBOL PANGGIL SPEAKER -->
                                    <button type="button"
                                        @click="triggerAction('call', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                                        title="Panggil siswa melalui pengeras suara speaker"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs transition-all active:scale-95 cursor-pointer">
                                        <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
                                        <span>{{ $status === 'called' ? 'Panggil Lagi' : 'PANGGIL' }}</span>
                                    </button>

                                    <!-- TOMBOL SELESAI MANUAL 1-KLIK -->
                                    <button type="button"
                                        @click="triggerAction('complete', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                                        title="Konfirmasi siswa telah pulang bersama penjemput"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-all active:scale-95 cursor-pointer">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        <span>SELESAI</span>
                                    </button>

                                    @if($status === 'called')
                                        <!-- TOMBOL RESET JIKA SALAH PENCET PANGGIL -->
                                        <button type="button"
                                            @click="triggerAction('reset', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                                            title="Salah Panggil? Kembalikan status ke Belum Dijemput"
                                            class="p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif
                                @elseif($status === 'completed')
                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold text-xs flex items-center gap-1 mr-1">
                                        <i data-lucide="check-check" class="w-4 h-4"></i>
                                        <span>Pulang</span>
                                    </span>
                                    <!-- TOMBOL RESET JIKA SALAH PENCET SELESAI -->
                                    <button type="button"
                                        @click="triggerAction('reset', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                                        title="Salah pencet selesai? Kembalikan status ke Belum Dijemput"
                                        class="p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-rose-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                    </button>
                                @elseif($status === 'cancelled')
                                    <!-- TOMBOL RESET JIKA INGIN AKTIFKAN KEMBALI -->
                                    <button type="button"
                                        @click="triggerAction('reset', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                                        title="Aktifkan kembali penjemputan"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                        <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                        <span>Aktifkan</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- MOBILE CARD VIEW -->
    <div class="grid grid-cols-1 gap-3 md:hidden">
        @foreach($studentList as $index => $item)
            @php
                $st = $item->student;
                $p = $item->pickup;
                $status = $item->status;
            @endphp
            <div class="rounded-2xl border p-4 bg-white dark:bg-slate-900 shadow-xs space-y-3 {{ $status === 'called' ? 'border-amber-500/50 bg-amber-50/20 dark:bg-amber-950/10 ring-1 ring-amber-500/30' : ($status === 'completed' ? 'border-emerald-500/30' : 'border-slate-200/80 dark:border-slate-800') }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-linear-to-tr {{ $status === 'called' ? 'from-amber-500 to-orange-600 animate-pulse' : ($status === 'completed' ? 'from-emerald-500 to-teal-600' : 'from-slate-600 to-slate-800') }} text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-xs">
                            {{ strtoupper(substr($st->full_name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 dark:text-slate-100 text-xs sm:text-sm">
                                {{ $st->full_name }}
                            </div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                                NIS: {{ $st->nis ?? '-' }}
                            </div>
                        </div>
                    </div>

                    <!-- BADGE STATUS -->
                    <div>
                        @if($status === 'called')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30 animate-pulse">
                                📢 Dipanggil
                            </span>
                        @elseif($status === 'completed')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                ✓ Selesai
                            </span>
                        @elseif($status === 'pending')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/25">
                                ⏳ Menunggu
                            </span>
                        @elseif($status === 'cancelled')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                Dibatalkan
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                Standar
                            </span>
                        @endif
                    </div>
                </div>

                <!-- INFO METODE & PENJEMPUT -->
                <div class="text-xs space-y-1 bg-slate-50 dark:bg-slate-800/40 p-2.5 rounded-xl border border-slate-100 dark:border-slate-800">
                    <div class="flex items-center justify-between text-slate-700 dark:text-slate-300">
                        <span class="font-medium">
                            @if($p)
                                {{ $p->pickup_method_label }}
                            @else
                                Dijemput Orang Tua
                            @endif
                        </span>
                        @if($p && $p->vehicle_plate)
                            <span class="px-2 py-0.5 rounded-md bg-slate-900 text-slate-50 dark:bg-slate-800 dark:text-slate-100 font-mono text-[10px] font-bold">
                                {{ $p->vehicle_plate }}
                            </span>
                        @endif
                    </div>
                    @if($p && $p->picker_name)
                        <div class="text-[11px] text-slate-500">
                            Nama: <strong class="text-slate-700 dark:text-slate-300">{{ $p->picker_name }}</strong>
                        </div>
                    @endif
                    @if($p && $p->notes)
                        <p class="text-[11px] text-slate-500 italic">"{{ $p->notes }}"</p>
                    @endif
                </div>

                <!-- TOMBOL AKSI CEPAT -->
                <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
                    @if($status !== 'completed' && $status !== 'cancelled')
                        <button type="button"
                            @click="triggerAction('call', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs cursor-pointer">
                            <i data-lucide="volume-2" class="w-4 h-4"></i>
                            <span>{{ $status === 'called' ? 'Panggil Ulang' : 'PANGGIL' }}</span>
                        </button>
                        <button type="button"
                            @click="triggerAction('complete', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs cursor-pointer">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>SELESAI</span>
                        </button>
                        @if($status === 'called')
                            <button type="button"
                                @click="triggerAction('reset', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                                class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-amber-600">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </button>
                        @endif
                    @else
                        <div class="text-xs font-bold text-emerald-600 flex items-center gap-1">
                            <i data-lucide="check-check" class="w-4 h-4"></i>
                            <span>Selesai Dijemput</span>
                        </div>
                        <button type="button"
                            @click="triggerAction('reset', {{ $st->id }}, {{ $p?->id ?? 'null' }}, '{{ addslashes($st->full_name) }}')"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-500 hover:text-rose-600 flex items-center gap-1">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Batal Selesai</span>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
