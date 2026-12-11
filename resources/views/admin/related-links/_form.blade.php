@csrf
@if ($errors->any())
    <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="space-y-5">
    <div>
        <label for="label" class="block text-sm font-medium text-gray-700">Nama Tautan</label>
        <input id="label" name="label" maxlength="60" required value="{{ old('label', $item->label) }}" placeholder="Contoh: Website Kabupaten" class="mt-1 block w-full rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Teks yang tampil pada menu Tautan Terkait. Maksimal 60 karakter.</p>
        @error('label')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="url" class="block text-sm font-medium text-gray-700">Link Tujuan</label>
        <input id="url" name="url" maxlength="500" required value="{{ old('url', $item->url) }}" placeholder="https://contoh.go.id atau /berita" class="mt-1 block w-full rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Untuk website lain, awali dengan <code>https://</code>. Untuk halaman di website ini, awali dengan <code>/</code> (contoh: <code>/berita</code>).</p>
        @error('url')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan</label>
        <input id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="mt-1 block w-32 rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Angka lebih kecil tampil lebih atas.</p>
        @error('sort_order')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col gap-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="open_in_new_tab" value="0">
            <input type="checkbox" name="open_in_new_tab" value="1" @checked(old('open_in_new_tab', $item->open_in_new_tab ?? false))>
            <span class="text-sm text-gray-700">Buka di tab baru</span>
        </label>
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
            <span class="text-sm text-gray-700">Tampilkan di website (Aktif)</span>
        </label>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white">{{ $submitLabel }}</button>
        <a href="{{ route('admin.related-links.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
