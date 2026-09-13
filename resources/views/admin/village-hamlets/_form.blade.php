@csrf
@if ($errors->any())
    <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nama Banjar / Dusun</label>
        <input id="name" name="name" maxlength="120" required value="{{ old('name', $item->name) }}" placeholder="Contoh: Banjar Tengah" class="mt-1 block w-full rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Gunakan nama resmi Banjar/Dusun yang digunakan desa.</p>
        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <label class="inline-flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
        <span class="text-sm text-gray-700">Status Aktif</span>
    </label>
    <p class="text-xs text-gray-500">Nonaktifkan hanya jika Banjar/Dusun tidak lagi digunakan untuk input data baru.</p>
    <div>
        <button class="rounded bg-blue-700 px-4 py-2 text-white">{{ $submitLabel }}</button>
        <a href="{{ route('admin.village-hamlets.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
