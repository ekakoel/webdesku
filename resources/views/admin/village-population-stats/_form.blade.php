@csrf
<div class="space-y-5">
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="year" class="block text-sm font-medium text-gray-700">Tahun Data</label>
            <input id="year" name="year" type="number" min="1990" max="2100" value="{{ old('year', $item->year ?? now()->year) }}" required placeholder="Contoh: 2026" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="category" class="block text-sm font-medium text-gray-700">Kategori</label>
            <select id="category" name="category" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="" @selected(old('category', $item->category ?? '') === '')>Pilih Kategori</option>
                @foreach ($categoryOptions as $key => $option)
                    <option value="{{ $key }}" @selected(old('category', $item->category ?? '') === $key)>{{ $option['label'] }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">Pilih kategori statistik sesuai data yang akan dicatat.</p>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="md:col-span-2">
            <label for="label" class="block text-sm font-medium text-gray-700">Label Statistik</label>
            <input id="label" name="label" type="text" maxlength="120" value="{{ old('label', $item->label ?? '') }}" required placeholder="Contoh: Hindu" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="value" class="block text-sm font-medium text-gray-700">Nilai</label>
            <input id="value" name="value" type="number" min="0" value="{{ old('value', $item->value ?? 0) }}" required placeholder="Contoh: 1250" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="unit" class="block text-sm font-medium text-gray-700">Satuan (Opsional)</label>
            <input id="unit" name="unit" type="text" maxlength="30" value="{{ old('unit', $item->unit ?? 'Orang') }}" placeholder="Contoh: orang" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan Tampil</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" placeholder="Contoh: 1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>

    <label class="inline-flex items-center gap-2">
        <input type="hidden" name="is_published" value="0">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published ?? true)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        <span class="text-sm text-gray-700">Tampilkan di Website</span>
    </label>
    <p class="text-xs text-gray-500">Aktifkan setelah data diverifikasi dan siap ditampilkan pada website publik.</p>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $submitLabel }}</button>
        <a href="{{ route('admin.village-population-stats.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
