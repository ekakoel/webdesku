@csrf
<div x-data="{ dimension: '{{ old('dimension', $item->dimension ?: \App\Models\VillagePopulationDemographic::DIMENSION_HAMLET) }}' }" class="space-y-5">
    <p class="rounded-md border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        Data ini digunakan untuk tabel demografi berdasarkan Banjar/Dusun, kewarganegaraan, atau suku/etnis. Masukkan jumlah agregat penduduk, bukan data rumah tangga atau NIK.
    </p>

    <div class="grid gap-4 md:grid-cols-3">
        <div>
            <label for="year" class="block text-sm font-medium text-gray-700">Tahun Data</label>
            <input id="year" name="year" type="number" min="1990" max="2100" value="{{ old('year', $item->year ?: now()->year) }}" required placeholder="Contoh: 2026" class="mt-1 block w-full rounded-md border-gray-300">
        </div>
        <div>
            <label for="dimension" class="block text-sm font-medium text-gray-700">Jenis Demografi</label>
            <select id="dimension" name="dimension" x-model="dimension" required class="mt-1 block w-full rounded-md border-gray-300">
                <option value="">Pilih Jenis Demografi</option>
                @foreach ($dimensionOptions as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="gender" class="block text-sm font-medium text-gray-700">Jenis Kelamin</label>
            <select id="gender" name="gender" required class="mt-1 block w-full rounded-md border-gray-300">
                <option value="" @selected(old('gender', $item->gender) === null)>Pilih Jenis Kelamin</option>
                @foreach ($genderOptions as $key => $label)
                    <option value="{{ $key }}" @selected(old('gender', $item->gender) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div x-show="dimension === 'hamlet'" x-cloak>
        <label for="village_hamlet_id" class="block text-sm font-medium text-gray-700">Banjar / Dusun</label>
        <select id="village_hamlet_id" name="village_hamlet_id" :required="dimension === 'hamlet'" class="mt-1 block w-full rounded-md border-gray-300">
            <option value="">Pilih Banjar / Dusun</option>
            @foreach ($hamlets as $hamlet)
                <option value="{{ $hamlet->id }}" @selected((int) old('village_hamlet_id', $item->village_hamlet_id) === $hamlet->id)>{{ $hamlet->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Pilih Banjar/Dusun sesuai sumber data demografi.</p>
    </div>

    <div x-show="dimension !== 'hamlet'" x-cloak>
        <label for="segment_label" class="block text-sm font-medium text-gray-700">Kategori / Segmen</label>
        <input id="segment_label" name="segment_label" type="text" maxlength="120" value="{{ old('segment_label', $item->segment_label) }}" :required="dimension !== 'hamlet'" placeholder="Contoh: WNI" class="mt-1 block w-full rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Gunakan nama kategori resmi yang digunakan pada sumber data.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="value" class="block text-sm font-medium text-gray-700">Jumlah Penduduk</label>
            <input id="value" name="value" type="number" min="0" value="{{ old('value', $item->value ?? 0) }}" required placeholder="Contoh: 125" class="mt-1 block w-full rounded-md border-gray-300">
        </div>
        <div>
            <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan Tampil</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" placeholder="Contoh: 1" class="mt-1 block w-full rounded-md border-gray-300">
        </div>
    </div>

    <div>
        <label for="source" class="block text-sm font-medium text-gray-700">Sumber Data (Opsional)</label>
        <input id="source" name="source" type="text" maxlength="255" value="{{ old('source', $item->source) }}" placeholder="Contoh: Profil Desa Tahun 2026" class="mt-1 block w-full rounded-md border-gray-300">
    </div>
    <div>
        <label for="notes" class="block text-sm font-medium text-gray-700">Catatan (Opsional)</label>
        <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Keterangan tambahan mengenai pembaruan data" class="mt-1 block w-full rounded-md border-gray-300">{{ old('notes', $item->notes) }}</textarea>
    </div>

    <label class="inline-flex items-center gap-2">
        <input type="hidden" name="is_published" value="0">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published ?? true)) class="rounded border-gray-300 text-blue-600">
        <span class="text-sm text-gray-700">Tampilkan di Website</span>
    </label>
    <p class="text-xs text-gray-500">Aktifkan setelah data diverifikasi dan siap ditampilkan pada website publik.</p>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $submitLabel }}</button>
        <a href="{{ route('admin.village-population-demographics.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
