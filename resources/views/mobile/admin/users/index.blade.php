<x-mobile-layout title="Manajemen Pengguna" subtitle="Akun Sistem & Hak Akses" :backUrl="route('mobile.menu')">
    <div class="space-y-3.5" x-data="{
        showAddModal: false,
        showEditModal: false,
        editUser: { id: '', name: '', email: '', role: 'employee', employee_id: '' },
        openEdit(user) {
            this.editUser = {
                id: user.id,
                name: user.name || '',
                email: user.email || '',
                role: user.role || 'employee',
                employee_id: user.employee_id ? String(user.employee_id) : ''
            };
            this.showEditModal = true;
        }
    }">

        <button type="button" @click="showAddModal = true"
            class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah User Baru</span>
        </button>

        {{-- Filters --}}
        <form method="GET" action="{{ route('users.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <div class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..."
                    class="flex-1 h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-slate-800 text-white text-xs font-semibold">Cari</button>
            </div>
            <select name="role" onchange="this.form.submit()" class="w-full h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                <option value="">Semua Role</option>
                <option value="super_admin" {{ request('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                <option value="admin_smp" {{ request('role') === 'admin_smp' ? 'selected' : '' }}>Admin SMP</option>
                <option value="kepala_sekolah" {{ request('role') === 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                <option value="waka" {{ request('role') === 'waka' ? 'selected' : '' }}>Waka</option>
                <option value="pimpinan" {{ request('role') === 'pimpinan' ? 'selected' : '' }}>Pimpinan Yayasan</option>
                <option value="manajemen" {{ request('role') === 'manajemen' ? 'selected' : '' }}>Manajemen Yayasan</option>
                <option value="employee" {{ request('role') === 'employee' ? 'selected' : '' }}>Pegawai</option>
            </select>
        </form>

        {{-- Users List --}}
        <div class="space-y-2.5">
            @forelse($users as $user)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $user->name }}</h4>
                                @if(auth()->id() === $user->id)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[9px] font-bold text-slate-500 uppercase">Anda</span>
                                @endif
                            </div>
                            <p class="text-[11px] font-mono text-slate-500 truncate">{{ $user->email }}</p>
                            @if($user->employee)
                                <p class="text-[10px] text-[#009846] dark:text-emerald-400 mt-0.5 truncate">Pegawai: {{ $user->employee->name }}</p>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 text-[10px] font-bold uppercase shrink-0">
                            {{ str_replace('_', ' ', $user->role) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        @if(auth()->id() !== $user->id)
                            <form action="{{ route('impersonate.start', $user->id) }}" method="POST" onsubmit="return confirm('Login sebagai {{ addslashes($user->name) }}?')">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#009846] font-semibold cursor-pointer">Login sbg</button>
                            </form>
                        @endif
                        <button type="button" @click="openEdit(@js($user))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        @if(auth()->id() !== $user->id)
                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus user ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Tidak ditemukan pengguna.</div>
            @endforelse
        </div>

        @if(method_exists($users, 'hasPages') && $users->hasPages())
            <div class="pt-1">{{ $users->links() }}</div>
        @endif

        {{-- Add Modal --}}
        <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showAddModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[88vh] overflow-y-auto p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Tambah User Baru</h3>
                    <button type="button" @click="showAddModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form action="{{ route('users.store') }}" method="POST" class="space-y-2.5">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Email *</label>
                        <input type="email" name="email" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Password (min 8) *</label>
                        <input type="password" name="password" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Role *</label>
                        <select name="role" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="employee">Pegawai (Employee)</option>
                            <option value="kepala_sekolah">Kepala Sekolah</option>
                            <option value="waka">Waka</option>
                            <option value="pimpinan">Pimpinan Yayasan</option>
                            <option value="manajemen">Manajemen Yayasan</option>
                            <option value="admin_smp">Admin SMP</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Hubungkan Pegawai</label>
                        <select name="employee_id" data-searchable="true" data-search-placeholder="Ketik nama pegawai..." class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="">-- Tidak Terhubung --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->nuptk_nip_nik ?? 'Tanpa NIP' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer">Simpan User</button>
                </form>
            </div>
        </div>

        {{-- Edit Modal --}}
        <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showEditModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[88vh] overflow-y-auto p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Edit Akun Pengguna</h3>
                    <button type="button" @click="showEditModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form :action="'{{ url('users') }}/' + editUser.id" method="POST" class="space-y-2.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" x-model="editUser.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Email *</label>
                        <input type="email" name="email" x-model="editUser.email" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Password Baru (Opsional)</label>
                        <input type="password" name="password" placeholder="Kosongkan jika tetap..." class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Role *</label>
                        <select name="role" x-model="editUser.role" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="employee">Pegawai (Employee)</option>
                            <option value="kepala_sekolah">Kepala Sekolah</option>
                            <option value="waka">Waka</option>
                            <option value="pimpinan">Pimpinan Yayasan</option>
                            <option value="manajemen">Manajemen Yayasan</option>
                            <option value="admin_smp">Admin SMP</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Hubungkan Pegawai</label>
                        <select name="employee_id" x-model="editUser.employee_id" data-searchable="true" data-search-placeholder="Ketik nama pegawai..." class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="">-- Tidak Terhubung --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer">Perbarui User</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
