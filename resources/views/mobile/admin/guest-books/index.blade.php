@php $isExecutive = auth()->user()?->isExecutive() ?? false; @endphp
<x-mobile-layout title="Buku Tamu" subtitle="Registrasi Tamu SMP" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        showFormModal: false,
        showViewModal: false,
        editMode: false,
        actionUrl: '{{ route('guest-books.store') }}',
        viewGuest: null,
        form: {
            category: 'Umum',
            date: '{{ now()->format('Y-m-d') }}',
            time: '{{ now()->format('H:i') }}',
            name: '',
            phone: '',
            institution: '',
            address: '',
            purpose: '',
            host_recipient: '',
            student_name: ''
        },
        openCreate() {
            this.editMode = false;
            this.actionUrl = '{{ route('guest-books.store') }}';
            this.form = {
                category: '{{ in_array($selectedCategory, ['Umum','Dinas','Puskesmas/Dinkes','SPMB']) ? $selectedCategory : 'Umum' }}',
                date: '{{ now()->format('Y-m-d') }}',
                time: '{{ now()->format('H:i') }}',
                name: '', phone: '', institution: '', address: '', purpose: '', host_recipient: '', student_name: ''
            };
            this.showFormModal = true;
        },
        openEdit(g) {
            this.editMode = true;
            this.actionUrl = '{{ url('guest-books') }}/' + g.id;
            this.form = {
                category: g.category || 'Umum',
                date: (g.date || '').substring(0, 10),
                time: (g.time || '').substring(0, 5),
                name: g.name || '',
                phone: g.phone || '',
                institution: g.institution || '',
                address: g.address || '',
                purpose: g.purpose || '',
                host_recipient: g.host_recipient || '',
                student_name: g.student_name || ''
            };
            this.showFormModal = true;
        }
    }">

        {{-- Top Actions --}}
        <div data-ajax-sync="top-actions" class="flex items-center gap-2">
            @if(!$isExecutive)
                <button type="button" @click="openCreate()"
                    class="flex-1 h-10 rounded-xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Catat Tamu</span>
                </button>
            @endif
            <a href="{{ route('buku-tamu.public') }}" target="_blank"
                class="h-10 px-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="tablet" class="w-4 h-4 text-[#009846]"></i>
                <span>Kiosk</span>
            </a>
            <a href="{{ route('guest-books.export.excel', ['month' => $selectedMonth, 'year' => $selectedYear, 'category' => $selectedCategory]) }}"
                class="h-10 px-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-[#009846]"></i>
                <span>Excel</span>
            </a>
            <a href="{{ route('guest-books.print', ['month' => $selectedMonth, 'year' => $selectedYear, 'category' => $selectedCategory]) }}" target="_blank"
                class="h-10 px-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="printer" class="w-4 h-4 text-slate-500"></i>
            </a>
        </div>

        {{-- Category Chips --}}
        <div data-ajax-links data-ajax-sync="chips" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            @foreach([
                'all' => ['Semua', $stats['total']],
                'SPMB' => ['SPMB', $stats['spmb']],
                'Dinas' => ['Dinas', $stats['dinas']],
                'Puskesmas/Dinkes' => ['Puskesmas', $stats['puskesmas']],
                'Umum' => ['Umum', $stats['umum']],
            ] as $catKey => [$catLabel, $catCount])
                @php $activeCat = $selectedCategory === $catKey || ($catKey === 'Puskesmas/Dinkes' && in_array($selectedCategory, ['Puskesmas/Dinkes', 'Puskesmas', 'Dinkes'])); @endphp
                <a href="{{ route('guest-books.index', array_merge(request()->query(), ['category' => $catKey, 'page' => 1])) }}"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 {{ $activeCat ? 'bg-[#009846] text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800' }}">
                    {{ $catLabel }} ({{ $catCount }})
                </a>
            @endforeach
        </div>

        @php
            \Carbon\Carbon::setLocale('id');
            $gbCur = \Carbon\Carbon::createFromDate((int)$selectedYear, (int)$selectedMonth, 1);
            $gbPrev = $gbCur->copy()->subMonth();
            $gbNext = $gbCur->copy()->addMonth();
            $gbQuery = array_filter(['category' => $selectedCategory, 'search' => $search], fn ($v) => $v !== null && $v !== '');
        @endphp

        {{-- Period Stepper --}}
        <div data-ajax-sync="stepper">
            @include('mobile.partials.period-stepper', [
                'label' => $gbCur->translatedFormat('F Y'),
                'prevUrl' => route('guest-books.index', array_merge($gbQuery, ['month' => $gbPrev->month, 'year' => $gbPrev->year])),
                'nextUrl' => route('guest-books.index', array_merge($gbQuery, ['month' => $gbNext->month, 'year' => $gbNext->year])),
            ])
        </div>

        {{-- Search Filter --}}
        <form method="GET" action="{{ route('guest-books.index') }}" class="flex items-center gap-2">
            <div data-ajax-sync="form-hiddens" class="hidden">
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
            </div>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama, kontak, instansi, siswa..."
                    class="w-full h-11 pl-10 pr-3.5 text-xs font-medium rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        {{-- Guest Cards --}}
        <div data-ajax-results class="space-y-3">
        <div class="space-y-2.5">
            @forelse($guests as $g)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 text-[10px] font-bold">{{ $g->category }}</span>
                                <span class="text-[11px] font-mono text-slate-400">{{ \Carbon\Carbon::parse($g->date)->format('d/m/Y') }} &bull; {{ $g->formatted_time }}</span>
                            </div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $g->name }}</h4>
                            <p class="text-[11px] font-mono text-slate-500">{{ $g->phone }} @if($g->institution) &bull; {{ $g->institution }} @endif</p>
                        </div>
                    </div>

                    @if($g->category === 'SPMB' && $g->student_name)
                        <p class="text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 rounded-xl px-2.5 py-1.5 font-medium">
                            Calon Siswa: <strong>{{ $g->student_name }}</strong>
                        </p>
                    @endif

                    @if($g->purpose)
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2">{{ $g->purpose }}</p>
                    @endif

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        <span class="text-slate-400">Penerima: <strong class="text-slate-600 dark:text-slate-300">{{ $g->host_recipient ?: '-' }}</strong></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="viewGuest = @js($g); showViewModal = true"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">
                                Detail
                            </button>
                            @if(!$isExecutive)
                                <button type="button" @click="openEdit(@js($g))"
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('guest-books.destroy', $g->id) }}" onsubmit="return confirm('Hapus catatan tamu ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="current_category" value="{{ $selectedCategory }}">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Belum ada catatan buku tamu pada filter ini.
                </div>
            @endforelse
        </div>

        @if($guests->hasPages())
            <div class="pt-1">{{ $guests->links() }}</div>
        @endif
        </div>

        {{-- View Detail Sheet --}}
        <div x-show="showViewModal && viewGuest" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showViewModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[82vh] overflow-y-auto p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="viewGuest?.name"></h3>
                    <button type="button" @click="showViewModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="space-y-1.5 text-slate-700 dark:text-slate-200">
                    <p><span class="text-slate-400">Kategori:</span> <strong x-text="viewGuest?.category"></strong></p>
                    <p><span class="text-slate-400">Kontak:</span> <strong x-text="viewGuest?.phone"></strong></p>
                    <p><span class="text-slate-400">Instansi:</span> <span x-text="viewGuest?.institution || '-'"></span></p>
                    <p><span class="text-slate-400">Alamat:</span> <span x-text="viewGuest?.address || '-'"></span></p>
                    <p><span class="text-slate-400">Penerima Tamu:</span> <span x-text="viewGuest?.host_recipient || '-'"></span></p>
                    <p><span class="text-slate-400">Keperluan:</span> <span x-text="viewGuest?.purpose || '-'"></span></p>
                    <template x-if="viewGuest?.student_name">
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30">
                            <p class="font-bold text-amber-800 dark:text-amber-300" x-text="'Calon Siswa: ' + viewGuest.student_name"></p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Create/Edit Form Sheet --}}
        <div x-show="showFormModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showFormModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[88vh] overflow-y-auto p-4 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Data Tamu' : 'Catat Tamu Baru'"></h3>
                    <button type="button" @click="showFormModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="actionUrl" method="POST" class="space-y-2.5 text-xs">
                    @csrf
                    <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="current_category" value="{{ $selectedCategory }}">

                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-1">
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori</label>
                            <select name="category" x-model="form.category" class="w-full h-9 px-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->name ?? $cat }}">{{ $cat->name ?? $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal</label>
                            <input type="date" name="date" x-model="form.date" required class="w-full h-9 px-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Jam</label>
                            <input type="time" name="time" x-model="form.time" class="w-full h-9 px-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Tamu / Wali *</label>
                            <input type="text" name="name" x-model="form.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">No. HP / WA *</label>
                            <input type="text" name="phone" x-model="form.phone" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                        </div>
                    </div>

                    <div x-show="form.category === 'SPMB'">
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Calon Siswa</label>
                        <input type="text" name="student_name" x-model="form.student_name" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Instansi</label>
                            <input type="text" name="institution" x-model="form.institution" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Diterima Oleh</label>
                            <input type="text" name="host_recipient" x-model="form.host_recipient" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Alamat</label>
                        <input type="text" name="address" x-model="form.address" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Keperluan Kunjungan</label>
                        <textarea name="purpose" rows="2" x-model="form.purpose" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800"></textarea>
                    </div>

                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold shadow-sm cursor-pointer">
                        Simpan Buku Tamu
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
