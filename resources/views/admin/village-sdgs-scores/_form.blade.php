@csrf
@php($selectedMode = old('score_mode', $score->score_mode ?: \App\Models\VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED))

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const mode = document.getElementById('score_mode');
        const officialFields = document.getElementById('official-provenance-fields');
        const legacyHelp = document.getElementById('legacy-provenance-help');
        const syncMode = () => {
            const official = mode.value === 'official_import';
            officialFields.classList.toggle('hidden', !official);
            legacyHelp.classList.toggle('hidden', official);
        };
        mode.addEventListener('change', syncMode);
        syncMode();
    });
</script>

<div class="space-y-5">
    <p class="rounded-md border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        Masukkan snapshot skor SDGs Desa dan hanya skor Goal yang tersedia. Nilai kosong berarti Goal belum tersedia; nilai 0 disimpan hanya bila tercatat pada sumber data.
    </p>

    <div>
        <label for="score_mode" class="block text-sm font-medium text-gray-700">Mode Data</label>
        <select id="score_mode" name="score_mode" required class="mt-1 block w-full rounded-md border-gray-300">
            <option value="{{ \App\Models\VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED }}" @selected($selectedMode === \App\Models\VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED)>Data Manual / Belum Terverifikasi</option>
            <option value="{{ \App\Models\VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT }}" @selected($selectedMode === \App\Models\VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT)>Data Resmi Pemerintah</option>
        </select>
        <p id="legacy-provenance-help" class="mt-1 text-sm text-amber-700">Data ini belum dinyatakan sebagai data resmi pemerintah.</p>
    </div>

    <div id="official-provenance-fields" class="hidden space-y-4 rounded-md border border-green-200 bg-green-50 p-4">
        <p class="text-sm text-green-800">Isi hanya dari sumber pemerintah yang dapat diverifikasi. Sumber data tercatat tetap berbeda dari instansi dan referensi resmi.</p>
        <div><label for="authority" class="block text-sm font-medium text-gray-700">Instansi Sumber</label><input id="authority" name="authority" type="text" maxlength="255" value="{{ old('authority', $score->authority) }}" placeholder="Contoh: Kementerian Desa" class="mt-1 block w-full rounded-md border-gray-300"></div>
        <div><label for="official_reference" class="block text-sm font-medium text-gray-700">Referensi Resmi</label><input id="official_reference" name="official_reference" type="text" maxlength="255" value="{{ old('official_reference', $score->official_reference) }}" placeholder="Contoh: SID Kemendesa Tahun 2026" class="mt-1 block w-full rounded-md border-gray-300"></div>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label for="source_version" class="block text-sm font-medium text-gray-700">Versi Data</label><input id="source_version" name="source_version" type="text" maxlength="255" value="{{ old('source_version', $score->source_version) }}" placeholder="Contoh: SDGs Desa 2026" class="mt-1 block w-full rounded-md border-gray-300"></div>
            <div><label for="source_date" class="block text-sm font-medium text-gray-700">Tanggal Sumber</label><input id="source_date" name="source_date" type="date" value="{{ old('source_date', $score->source_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-md border-gray-300"></div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div><label for="year" class="block text-sm font-medium text-gray-700">Tahun</label><input id="year" name="year" type="number" min="1990" max="2100" required value="{{ old('year', $score->year ?: now()->year) }}" placeholder="Contoh: 2026" class="mt-1 block w-full rounded-md border-gray-300"></div>
        <div><label for="overall_score" class="block text-sm font-medium text-gray-700">Skor SDGs Desa</label><input id="overall_score" name="overall_score" type="number" min="0" step="0.01" required value="{{ old('overall_score', $score->overall_score) }}" placeholder="Contoh: 54.76" class="mt-1 block w-full rounded-md border-gray-300"></div>
    </div>
    <div><label for="source" class="block text-sm font-medium text-gray-700">Sumber Data Tercatat</label><input id="source" name="source" type="text" maxlength="255" value="{{ old('source', $score->source) }}" placeholder="Contoh: Data SDGs Desa Tahun 2026" class="mt-1 block w-full rounded-md border-gray-300"></div>
    <div><label for="notes" class="block text-sm font-medium text-gray-700">Catatan Internal</label><textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300">{{ old('notes', $score->notes) }}</textarea></div>

    <div>
        <h3 class="text-base font-semibold text-gray-800">Skor 18 Goals</h3>
        <p class="mt-1 text-sm text-gray-600">Kosongkan jika skor Goal belum tersedia.</p>
        <div class="mt-3 grid gap-4 md:grid-cols-2">
            @foreach ($goals as $number => $label)
                <div><label for="goal-{{ $number }}" class="block text-sm font-medium text-gray-700">Goal {{ $number }} — {{ $label }}</label><input id="goal-{{ $number }}" name="goals[{{ $number }}]" type="number" min="0" step="0.01" value="{{ old('goals.'.$number, $goalValues[$number] ?? '') }}" placeholder="Contoh: 55.27" class="mt-1 block w-full rounded-md border-gray-300"></div>
            @endforeach
        </div>
    </div>

    <label class="inline-flex items-center gap-2"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $score->is_published ?? true)) class="rounded border-gray-300 text-blue-600"><span class="text-sm text-gray-700">Publikasikan snapshot saat public UI tersedia</span></label>
    <div class="flex items-center gap-3"><button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $submitLabel }}</button><a href="{{ route('admin.village-sdgs-scores.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a></div>
</div>
