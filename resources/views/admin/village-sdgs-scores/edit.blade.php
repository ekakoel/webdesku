<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Ubah Snapshot SDGs Desa</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        @if ($isSystemManaged)
            <div class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">Hasil Perhitungan Sistem bersifat read-only. Mode, skor, Goal, dan provenance tidak dapat diubah dari formulir admin.</div>
                <dl class="grid gap-3 text-sm md:grid-cols-2"><div><dt class="font-medium text-gray-700">Mode Data</dt><dd>{{ $score->scoreModeLabel() }}</dd></div><div><dt class="font-medium text-gray-700">Calculation Run</dt><dd>{{ $score->calculation_run_id ?: '-' }}</dd></div><div><dt class="font-medium text-gray-700">Standard SDGs</dt><dd>{{ $score->sdgs_standard_id ?: '-' }}</dd></div><div><dt class="font-medium text-gray-700">Tahun</dt><dd>{{ $score->year }}</dd></div></dl>
                <a href="{{ route('admin.village-sdgs-scores.index') }}" class="text-sm text-blue-700 hover:underline">Kembali</a>
            </div>
        @else
            @if ($errors->any())<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="bg-white p-6 shadow-sm sm:rounded-lg"><form action="{{ route('admin.village-sdgs-scores.update', $score) }}" method="POST">@method('PUT') @include('admin.village-sdgs-scores._form', ['submitLabel' => 'Perbarui Snapshot'])</form></div>
        @endif
    </div></div>
</x-app-layout>
