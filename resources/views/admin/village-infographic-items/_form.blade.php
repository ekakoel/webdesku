@csrf
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const category = document.getElementById('category');
        const inputs = ['title', 'value', 'unit'].reduce((fields, id) => ({ ...fields, [id]: document.getElementById(id) }), {});
        const examples = {
            geografi_iklim: { title: 'Contoh: Curah Hujan', value: 'Contoh: 1800', unit: 'Contoh: mm/tahun' },
            ekonomi_jps: { title: 'Contoh: Program Keluarga Harapan (PKH)', value: 'Contoh: 125', unit: 'Contoh: keluarga' },
            ekonomi_koperasi: { title: 'Contoh: Koperasi Simpan Pinjam', value: 'Contoh: 3', unit: 'Contoh: unit' },
            kesehatan_penyakit: { title: 'Contoh: Demam Berdarah', value: 'Contoh: 12', unit: 'Contoh: kasus' },
        };
        const generic = { title: 'Contoh: Nama indikator', value: 'Contoh: 125', unit: 'Contoh: orang' };
        const updateExamples = () => {
            const current = examples[category?.value] || generic;
            Object.entries(current).forEach(([id, placeholder]) => inputs[id]?.setAttribute('placeholder', placeholder));
        };

        category?.addEventListener('change', updateExamples);
        updateExamples();
    });
</script>
<div class="space-y-5">
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="category" class="block text-sm font-medium text-gray-700">Kategori</label>
            <select id="category" name="category" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="" @selected(old('category', $item->category ?? '') === '')>Pilih Kategori</option>
                @foreach ($categoryOptions as $key => $label)
                    <option value="{{ $key }}" @selected(old('category', $item->category ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="title" class="block text-sm font-medium text-gray-700">Nama Indikator</label>
            <input id="title" name="title" type="text" value="{{ old('title', $item->title ?? '') }}" required placeholder="Contoh: Nama indikator" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="year" class="block text-sm font-medium text-gray-700">Tahun Data</label>
            <input id="year" name="year" type="number" min="1990" max="2100" value="{{ old('year', $item->year ?? '') }}" placeholder="Contoh: 2026" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <p class="mt-1 text-xs text-gray-500">Isi jika data bersifat historis/tahunan.</p>
        </div>
        <div>
            <label for="value" class="block text-sm font-medium text-gray-700">Nilai</label>
            <input id="value" name="value" type="text" value="{{ old('value', $item->value ?? '') }}" placeholder="Contoh: 125" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="unit" class="block text-sm font-medium text-gray-700">Satuan</label>
            <input id="unit" name="unit" type="text" value="{{ old('unit', $item->unit ?? '') }}" placeholder="Contoh: orang" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="source" class="block text-sm font-medium text-gray-700">Sumber Data</label>
            <input id="source" name="source" type="text" value="{{ old('source', $item->source ?? '') }}" placeholder="Contoh: Profil Desa Tahun 2026" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="icon" class="block text-sm font-medium text-gray-700">Icon Font Awesome (opsional)</label>
            <input id="icon" name="icon" type="text" value="{{ old('icon', $item->icon ?? '') }}" placeholder="contoh: fa-solid fa-chart-pie" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="color" class="block text-sm font-medium text-gray-700">Warna Badge</label>
            <input id="color" name="color" type="text" value="{{ old('color', $item->color ?? '#64748b') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan Tampil</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div>
        <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi</label>
        <textarea id="description" name="description" rows="3" placeholder="Contoh: Keterangan tambahan mengenai data ini" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $item->description ?? '') }}</textarea>
    </div>
    <div>
        <label for="notes" class="block text-sm font-medium text-gray-700">Catatan Internal/Metodologi</label>
        <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Keterangan tambahan mengenai data ini" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $item->notes ?? '') }}</textarea>
    </div>
    <label class="inline-flex items-center gap-2">
        <input type="hidden" name="is_published" value="0">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published ?? true)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        <span class="text-sm text-gray-700">Tampilkan di Website</span>
    </label>
    <p class="text-xs text-gray-500">Aktifkan setelah data diverifikasi dan siap ditampilkan pada website publik.</p>
    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $submitLabel }}</button>
        <a href="{{ route('admin.village-infographic-items.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
