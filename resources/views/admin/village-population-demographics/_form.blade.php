@csrf
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const examples = { year: 'Contoh: 2026', segment_label: 'Contoh: WNI', value: 'Contoh: 125', source: 'Contoh: Profil Desa Tahun 2026', notes: 'Contoh: Catatan pembaruan data.' };
        Object.entries(examples).forEach(([id, placeholder]) => document.getElementById(id)?.setAttribute('placeholder', placeholder));
    });
</script>
<div x-data="{ dimension: '{{ old('dimension', $item->dimension ?: \App\Models\VillagePopulationDemographic::DIMENSION_HAMLET) }}' }" class="space-y-5">
    <p class="rounded-md border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">Data ini hanya menyimpan agregat jiwa. Untuk Banjar, sistem membentuk kunci segmen dari Banjar yang dipilih; jangan memasukkan data rumah tangga atau NIK.</p>
    <div class="grid gap-4 md:grid-cols-3">
        <div><label for="year" class="block text-sm font-medium text-gray-700">Tahun</label><input id="year" name="year" type="number" min="1990" max="2100" value="{{ old('year', $item->year ?: now()->year) }}" required class="mt-1 block w-full rounded-md border-gray-300"></div>
        <div><label for="dimension" class="block text-sm font-medium text-gray-700">Dimensi</label><select id="dimension" name="dimension" x-model="dimension" required class="mt-1 block w-full rounded-md border-gray-300">@foreach ($dimensionOptions as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
        <div><label for="gender" class="block text-sm font-medium text-gray-700">Jenis Kelamin</label><select id="gender" name="gender" required class="mt-1 block w-full rounded-md border-gray-300">@foreach ($genderOptions as $key => $label)<option value="{{ $key }}" @selected(old('gender', $item->gender) === $key)>{{ $label }}</option>@endforeach</select></div>
    </div>
    <div x-show="dimension === 'hamlet'" x-cloak>
        <label for="village_hamlet_id" class="block text-sm font-medium text-gray-700">Banjar</label>
        <select id="village_hamlet_id" name="village_hamlet_id" :required="dimension === 'hamlet'" class="mt-1 block w-full rounded-md border-gray-300"><option value="">Pilih Banjar</option>@foreach ($hamlets as $hamlet)<option value="{{ $hamlet->id }}" @selected((int) old('village_hamlet_id', $item->village_hamlet_id) === $hamlet->id)>{{ $hamlet->name }}</option>@endforeach</select>
        <p class="mt-1 text-xs text-gray-500">Kunci segmen Banjar dibuat otomatis oleh server dan tidak dapat diubah dari formulir.</p>
    </div>
    <div x-show="dimension !== 'hamlet'" x-cloak>
        <label for="segment_label" class="block text-sm font-medium text-gray-700">Nama Kategori/Segmen</label>
        <input id="segment_label" name="segment_label" type="text" maxlength="120" value="{{ old('segment_label', $item->segment_label) }}" :required="dimension !== 'hamlet'" placeholder="Contoh: Warga Negara Indonesia" class="mt-1 block w-full rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Kunci normalisasi dibuat otomatis dari nama kategori agar stabil untuk validasi duplikasi.</p>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div><label for="value" class="block text-sm font-medium text-gray-700">Nilai (Jiwa)</label><input id="value" name="value" type="number" min="0" value="{{ old('value', $item->value ?? 0) }}" required class="mt-1 block w-full rounded-md border-gray-300"></div>
        <div><label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan Tampil</label><input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="mt-1 block w-full rounded-md border-gray-300"></div>
    </div>
    <div><label for="source" class="block text-sm font-medium text-gray-700">Sumber (opsional)</label><input id="source" name="source" type="text" maxlength="255" value="{{ old('source', $item->source) }}" class="mt-1 block w-full rounded-md border-gray-300"></div>
    <div><label for="notes" class="block text-sm font-medium text-gray-700">Catatan (opsional)</label><textarea id="notes" name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300">{{ old('notes', $item->notes) }}</textarea></div>
    <label class="inline-flex items-center gap-2"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published ?? true)) class="rounded border-gray-300 text-blue-600"><span class="text-sm text-gray-700">Tampilkan saat data publik Phase 2D tersedia</span></label>
    <div class="flex items-center gap-3"><button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $submitLabel }}</button><a href="{{ route('admin.village-population-demographics.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a></div>
</div>
