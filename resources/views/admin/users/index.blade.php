<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manajemen User</h2>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Tambah User
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="mb-4 rounded-md border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                <strong>Admin</strong> mengelola seluruh fitur dan user. <strong>Operator</strong> mengelola konten, layanan, dan data desa.
                <strong>Aparat</strong> mengelola berita, agenda, pengumuman, galeri, pengajuan layanan, dan pengaduan tanpa dapat menghapus data.
                User tidak dapat dihapus, hanya dinonaktifkan.
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1">
                            <label for="q" class="block text-sm font-medium text-gray-700">Cari nama / email</label>
                            <input id="q" name="q" value="{{ $search }}" class="mt-1 block w-full rounded-md border-gray-300" placeholder="Ketik nama atau email">
                        </div>
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
                            <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 sm:w-48">
                                <option value="">Semua role</option>
                                @foreach ($roleOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="rounded-md bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Terapkan</button>
                            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Reset</a>
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="px-3 py-2 text-left font-semibold">Nama</th>
                                    <th class="px-3 py-2 text-left font-semibold">Email</th>
                                    <th class="px-3 py-2 text-left font-semibold">Role</th>
                                    <th class="px-3 py-2 text-left font-semibold">Status</th>
                                    <th class="px-3 py-2 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $item)
                                    <tr class="border-b">
                                        <td class="px-3 py-3 font-medium text-gray-800">
                                            {{ $item->name }}
                                            @if (auth()->user()->is($item))
                                                <span class="ml-1 text-xs font-normal text-gray-500">(Anda)</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-gray-600">{{ $item->email }}</td>
                                        <td class="px-3 py-3">{{ $item->roleLabel() }}</td>
                                        <td class="px-3 py-3">
                                            @if ($item->is_active)
                                                <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-semibold text-blue-800">Aktif</span>
                                            @else
                                                <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            <a href="{{ route('admin.users.edit', $item) }}" class="text-blue-700 hover:underline">Ubah</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3 py-6 text-center text-gray-500">Tidak ada user yang cocok.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $items->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
