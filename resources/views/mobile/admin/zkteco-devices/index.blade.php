<x-mobile-layout title="Mesin ZKTeco" subtitle="Perangkat Sidik Jari & Wajah" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" x-data="{
        showAddModal: false,
        showEditModal: false,
        editForm: { id: '', name: '', ip_address: '', port: '4370', model_name: 'ZKTeco K40', location: '' },
        openEdit(d) {
            this.editForm = {
                id: d.id, name: d.name || '', ip_address: d.ip_address || '',
                port: d.port || '4370', model_name: d.model_name || 'ZKTeco K40', location: d.location || ''
            };
            this.showEditModal = true;
        },
        pingDevice(id) {
            fetch('{{ url('zkteco-devices') }}/' + id + '/ping', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            }).then(() => location.reload());
        }
    }">

        <button type="button" @click="showAddModal = true"
            class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Daftarkan Perangkat</span>
        </button>

        <div class="space-y-2.5">
            @forelse($devices as $device)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $device->name }}</h4>
                            <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $device->ip_address }}:{{ $device->port }} &bull; {{ $device->model_name }}</p>
                            @if($device->location)
                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $device->location }}</p>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $device->is_online ? 'bg-emerald-50 text-[#009846]' : 'bg-rose-50 text-rose-600' }}">
                            {{ $device->is_online ? 'Online' : 'Offline' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        <button type="button" @click="pingDevice({{ $device->id }})"
                            class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#009846] font-bold cursor-pointer">Ping</button>
                        <button type="button" @click="openEdit(@js($device))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        <form method="POST" action="{{ route('zkteco-devices.destroy', $device->id) }}" onsubmit="return confirm('Hapus perangkat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada perangkat ZKTeco terdaftar.</div>
            @endforelse
        </div>

        {{-- Add Modal --}}
        <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showAddModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Tambah Perangkat ZKTeco</h3>
                    <button type="button" @click="showAddModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form action="{{ route('zkteco-devices.store') }}" method="POST" class="space-y-2.5">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Mesin *</label>
                        <input type="text" name="name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">IP Address *</label>
                            <input type="text" name="ip_address" required placeholder="192.168.1.201" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Port *</label>
                            <input type="number" name="port" value="4370" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Model Mesin *</label>
                        <input type="text" name="model_name" value="ZKTeco K40" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Lokasi</label>
                        <input type="text" name="location" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer">Simpan Perangkat</button>
                </form>
            </div>
        </div>

        {{-- Edit Modal --}}
        <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showEditModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Edit Perangkat ZKTeco</h3>
                    <button type="button" @click="showEditModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form :action="'{{ url('zkteco-devices') }}/' + editForm.id" method="POST" class="space-y-2.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Mesin *</label>
                        <input type="text" name="name" x-model="editForm.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">IP Address *</label>
                            <input type="text" name="ip_address" x-model="editForm.ip_address" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Port *</label>
                            <input type="number" name="port" x-model="editForm.port" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Model Mesin *</label>
                        <input type="text" name="model_name" x-model="editForm.model_name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Lokasi</label>
                        <input type="text" name="location" x-model="editForm.location" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer">Perbarui Perangkat</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
