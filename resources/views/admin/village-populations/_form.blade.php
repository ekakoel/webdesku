@csrf
<div class="space-y-5">
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="year" class="block text-sm font-medium text-gray-700">Tahun Data</label>
            <input id="year" name="year" type="number" min="1990" max="2100" value="{{ old('year', $item->year ?? now()->year) }}" required placeholder="Contoh: 2026" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="households" class="block text-sm font-medium text-gray-700">Jumlah Keluarga / KK</label>
            <input id="households" name="households" type="number" min="0" value="{{ old('households', $item->households ?? 0) }}" placeholder="Contoh: 1325" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="male" class="block text-sm font-medium text-gray-700">Jumlah Laki-laki</label>
            <input id="male" name="male" type="number" min="0" value="{{ old('male', $item->male ?? 0) }}" required placeholder="Contoh: 2450" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="female" class="block text-sm font-medium text-gray-700">Jumlah Perempuan</label>
            <input id="female" name="female" type="number" min="0" value="{{ old('female', $item->female ?? 0) }}" required placeholder="Contoh: 2510" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <p class="text-xs text-gray-500">Jumlah penduduk total dihitung dari data laki-laki dan perempuan.</p>
    <div>
        <label for="notes" class="block text-sm font-medium text-gray-700">Catatan</label>
        <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Data hasil pemutakhiran profil desa tahun 2026" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $item->notes ?? '') }}</textarea>
    </div>
    <div>
        <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan Tampil</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
    </div>
    <label class="inline-flex items-center gap-2">
        <input type="hidden" name="is_published" value="0">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published ?? true)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        <span class="text-sm text-gray-700">Tampilkan di Website</span>
    </label>
    <p class="text-xs text-gray-500">Aktifkan setelah data diverifikasi dan siap ditampilkan pada website publik.</p>
    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $submitLabel }}</button>
        <a href="{{ route('admin.village-populations.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
