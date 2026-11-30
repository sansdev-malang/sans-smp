<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4" x-data="{
        activePermit: null,
        isApproveModalOpen: false,
        isRejectModalOpen: false,
        isAttachmentModalOpen: false,
        attachmentUrl: '',
        openApprove(permit) {
            this.activePermit = permit;
            this.isApproveModalOpen = true;
        },
        openReject(permit) {
            this.activePermit = permit;
            this.isRejectModalOpen = true;
        },
        viewAttachment(url) {
            this.attachmentUrl = url;
            this.isAttachmentModalOpen = true;
        }
    }">

        <!-- HEADER SECTION -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 w-full text-left">
            <div class="flex flex-col gap-0.5">
                <div class="flex items-center gap-2">
                    <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Persetujuan Izin Siswa</h2>
                    @if($pendingCount > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/25">
                            {{ $pendingCount }} Menunggu
                        </span>
                    @endif
                </div>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                    Verifikasi surat izin sakit, izin keluarga, atau dinas lomba yang diajukan wali murid melalui portal sans-parent.
                </p>
            </div>

            <!-- Link Kembali ke Absensi Murid -->
            <div class="flex items-center gap-2">
                <a href="{{ route('student-attendances.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors shadow-xs">
                    <i data-lucide="calendar-check" class="w-3.5 h-3.5 text-emerald-500"></i>
                    <span>Buka Absensi Kelas</span>
                </a>
            </div>
        </section>

        <!-- FLASH NOTIFICATION -->
        @if(session('success'))
            <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 p-3 sm:p-3.5 rounded-xl flex items-start gap-2.5 text-xs shadow-xs">
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5"></i>
                <div>
                    <span class="font-bold">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- FILTER & ACTION BAR -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3 sm:p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('student-permits.index') }}" class="flex flex-wrap items-center gap-2.5">
                <!-- Filter Status -->
                <select name="status" onchange="this.form.submit()" class="h-8.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-2.5 text-xs font-medium text-slate-800 dark:text-slate-200 shadow-xs focus:ring-1 focus:ring-indigo-500 cursor-pointer">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                    <option value="approved" {{ $statusFilter === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>

                <!-- Filter Kelas -->
                <select name="classroom_id" onchange="this.form.submit()" class="h-8.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-2.5 text-xs font-medium text-slate-800 dark:text-slate-200 shadow-xs focus:ring-1 focus:ring-indigo-500 cursor-pointer">
                    <option value="">Semua Kelompok Belajar / Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassroomId == $cls->id ? 'selected' : '' }}>
                            {{ $cls->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                Total: <strong>{{ $permits->total() }}</strong> pengajuan izin
            </div>
        </div>

        <!-- TABLE LIST PENGAJUAN IZIN -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-xs">
            @if($permits->isEmpty())
                <div class="p-10 text-center space-y-2.5">
                    <div class="mx-auto w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400">
                        <i data-lucide="file-check" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-0.5">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Tidak Ada Pengajuan Izin</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Belum ada surat izin yang diajukan wali murid untuk kriteria ini.
                        </p>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 text-slate-500 dark:text-slate-400 font-semibold text-[11px]">
                                <th class="py-3 px-3 sm:px-4">Siswa & Kelas</th>
                                <th class="py-3 px-3">Jenis Izin</th>
                                <th class="py-3 px-3">Rentang Tanggal</th>
                                <th class="py-3 px-3 sm:px-4">Alasan & Lampiran</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Aksi Wali Kelas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-800 dark:text-slate-200">
                            @foreach($permits as $permit)
                                @php
                                    $diff = \Carbon\Carbon::parse($permit->start_date)->diffInDays(\Carbon\Carbon::parse($permit->end_date)) + 1;
                                @endphp
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                    <!-- Siswa & Kelas -->
                                    <td class="py-3.5 px-3 sm:px-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-900 dark:text-slate-100 text-xs">
                                            {{ $permit->student?->full_name ?? 'Siswa' }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            NIS: {{ $permit->student?->nis ?? '-' }} &bull; {{ $permit->classroom?->name ?? '-' }}
                                        </div>
                                    </td>

                                    <!-- Jenis Izin -->
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        @if($permit->type === 'sakit')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                                <i data-lucide="heart-pulse" class="w-3 h-3"></i> Sakit
                                            </span>
                                        @elseif($permit->type === 'lomba')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-500/15 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                <i data-lucide="award" class="w-3 h-3"></i> Lomba / Dinas
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-500/15 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                <i data-lucide="file-text" class="w-3 h-3"></i> Izin Keluarga
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Rentang Tanggal -->
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <div class="font-semibold text-xs text-slate-800 dark:text-slate-200">
                                            {{ \Carbon\Carbon::parse($permit->start_date)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($permit->end_date)->translatedFormat('d M Y') }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Durasi: <strong>{{ $diff }} Hari</strong>
                                        </div>
                                    </td>

                                    <!-- Alasan & Lampiran -->
                                    <td class="py-3.5 px-3 sm:px-4 max-w-xs">
                                        <div class="text-xs text-slate-700 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                            {{ $permit->reason }}
                                        </div>
                                        @if($permit->attachment_path)
                                            <div class="mt-1">
                                                <a href="/{{ ltrim($permit->attachment_path, '/') }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                                    <i data-lucide="paperclip" class="w-3 h-3"></i>
                                                    <span>Lihat Surat Dokter / Lampiran</span>
                                                </a>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Status -->
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        @if($permit->status === 'approved')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                                <i data-lucide="check" class="w-3 h-3"></i> Disetujui
                                            </span>
                                            <div class="text-[10px] text-slate-400 mt-0.5">
                                                {{ $permit->approver?->name ? 'Oleh ' . $permit->approver->name : 'Disetujui' }}
                                            </div>
                                        @elseif($permit->status === 'rejected')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                                <i data-lucide="x" class="w-3 h-3"></i> Ditolak
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                <i data-lucide="clock" class="w-3 h-3"></i> Menunggu
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Aksi -->
                                    <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                        @if($permit->status === 'pending')
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button" @click="openApprove({{ json_encode($permit) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-xs transition-colors cursor-pointer">
                                                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                    <span>Setujui</span>
                                                </button>
                                                <button type="button" @click="openReject({{ json_encode($permit) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-rose-200 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 hover:bg-rose-100 font-semibold text-[11px] shadow-xs transition-colors cursor-pointer">
                                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                    <span>Tolak</span>
                                                </button>
                                            </div>
                                        @else
                                            <div class="text-[11px] text-slate-400 italic">
                                                Sudah diproses
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $permits->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL APPROVE -->
        <div x-show="isApproveModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="isApproveModalOpen = false" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-md p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i>
                        <span>Setujui Izin Siswa</span>
                    </h3>
                    <button type="button" @click="isApproveModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="activePermit ? '{{ url('student-permits') }}/' + activePermit.id + '/approve' : '#'" method="POST" class="space-y-3.5">
                    @csrf
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Anda akan menyetujui surat izin ananda <strong class="text-slate-900 dark:text-slate-100" x-text="activePermit?.student?.full_name"></strong>. 
                        Data presensi ananda untuk tanggal izin akan <span class="text-emerald-600 font-semibold">otomatis terisi di absensi kelas</span>.
                    </p>

                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Catatan / Pesan Guru untuk Wali Murid (Opsional):</label>
                        <textarea name="teacher_note" rows="2" placeholder="Contoh: Syafakallah ananda, semoga lekas sehat dan ceria kembali." class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-2.5 focus:ring-1 focus:ring-emerald-500"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="isApproveModalOpen = false" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-xs transition-colors">
                            Ya, Setujui & Otomatisasi Absensi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL REJECT -->
        <div x-show="isRejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="isRejectModalOpen = false" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-md p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <i data-lucide="x-circle" class="w-4 h-4 text-rose-500"></i>
                        <span>Tolak Pengajuan Izin</span>
                    </h3>
                    <button type="button" @click="isRejectModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="activePermit ? '{{ url('student-permits') }}/' + activePermit.id + '/reject' : '#'" method="POST" class="space-y-3.5">
                    @csrf
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Mohon berikan alasan penolakan izin kepada wali murid dari ananda <strong class="text-slate-900 dark:text-slate-100" x-text="activePermit?.student?.full_name"></strong>:
                    </p>

                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Alasan Penolakan (Wajib Diisi):</label>
                        <textarea name="teacher_note" required rows="2" placeholder="Contoh: Bertepatan dengan jadwal Asesmen Nasional, mohon koordinasi langsung dengan sekolah." class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-2.5 focus:ring-1 focus:ring-rose-500"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="isRejectModalOpen = false" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-xs transition-colors">
                            Tolak Izin
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-admin-layout>
