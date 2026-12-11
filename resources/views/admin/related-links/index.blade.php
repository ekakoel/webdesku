<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tautan Terkait</h2>
            <a href="{{ route('admin.related-links.create') }}" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Tambah Tautan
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
                Tautan yang aktif tampil pada menu <strong>Tautan Terkait</strong> di header website. Jika belum ada tautan aktif, menu tersebut otomatis disembunyikan.
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="px-3 py-2 text-left font-semibold">Nama Tautan</th>
                                <th class="px-3 py-2 text-left font-semibold">Link Tujuan</th>
                                <th class="px-3 py-2 text-left font-semibold">Urutan</th>
                                <th class="px-3 py-2 text-left font-semibold">Status</th>
                                <th class="px-3 py-2 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr class="border-b">
                                    <td class="px-3 py-3 font-medium text-gray-800">{{ $item->label }}</td>
                                    <td class="px-3 py-3">
                                        <span class="block max-w-xs truncate text-gray-600" title="{{ $item->url }}">{{ $item->url }}</span>
                                        @if ($item->open_in_new_tab)
                                            <span class="text-xs text-gray-500">Dibuka di tab baru</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">{{ $item->sort_order }}</td>
                                    <td class="px-3 py-3">
                                        @if ($item->is_active)
                                            <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-semibold text-blue-800">Aktif</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.related-links.edit', $item) }}" class="text-blue-700 hover:underline">Ubah</a>
                                        <form action="{{ route('admin.related-links.destroy', $item) }}" method="POST" class="inline-block ml-3" onsubmit="return confirm('Hapus tautan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-6 text-center text-gray-500">Belum ada tautan. Klik "Tambah Tautan" untuk menambahkan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="mt-4">
                        {{ $items->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
