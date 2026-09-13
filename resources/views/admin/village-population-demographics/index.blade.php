<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Kelola Demografi Penduduk</h2>
            <a href="{{ route('admin.village-population-demographics.create') }}" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Tambah Data</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form action="{{ route('admin.village-population-demographics.index') }}" class="grid gap-3 md:grid-cols-[220px_1fr_auto_auto]">
                    <select name="year" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua Tahun</option>
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption }}" @selected($year === (int) $yearOption)>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                    <select name="dimension" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="all" @selected($dimension === 'all')>Semua Dimensi</option>
                        @foreach ($dimensionOptions as $key => $label)
                            <option value="{{ $key }}" @selected($dimension === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Filter</button>
                    <a href="{{ route('admin.village-population-demographics.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">Reset</a>
                </form>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto p-6">
                    <table class="min-w-full text-sm">
                        <thead><tr class="border-b"><th class="px-3 py-2 text-left">Tahun</th><th class="px-3 py-2 text-left">Dimensi</th><th class="px-3 py-2 text-left">Segmen</th><th class="px-3 py-2 text-left">Gender</th><th class="px-3 py-2 text-left">Nilai</th><th class="px-3 py-2 text-left">Status</th><th class="px-3 py-2 text-right">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($items as $row)
                                <tr class="border-b">
                                    <td class="px-3 py-3">{{ $row->year }}</td>
                                    <td class="px-3 py-3">{{ $row->dimensionLabel() }}</td>
                                    <td class="px-3 py-3">{{ $row->hamlet?->name ?? $row->segment_label ?? '-' }}</td>
                                    <td class="px-3 py-3">{{ $row->genderLabel() }}</td>
                                    <td class="px-3 py-3">{{ number_format($row->value, 0, ',', '.') }} Jiwa</td>
                                    <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs font-semibold {{ $row->is_published ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">{{ $row->is_published ? 'Publik' : 'Draf' }}</span></td>
                                    <td class="px-3 py-3 text-right"><a href="{{ route('admin.village-population-demographics.edit', $row) }}" class="text-blue-700 hover:underline">Ubah</a><form action="{{ route('admin.village-population-demographics.destroy', $row) }}" method="POST" class="ml-3 inline-block" onsubmit="return confirm('Hapus data demografi ini?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Hapus</button></form></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-3 py-6 text-center text-gray-500">Belum ada data demografi penduduk.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-4">{{ $items->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
