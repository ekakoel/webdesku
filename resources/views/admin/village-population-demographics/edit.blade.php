<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Ubah Demografi Penduduk</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">@if ($errors->any())<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif<div class="bg-white p-6 shadow-sm sm:rounded-lg"><form action="{{ route('admin.village-population-demographics.update', $item) }}" method="POST">@method('PUT') @include('admin.village-population-demographics._form', ['submitLabel' => 'Perbarui Data'])</form></div></div></div>
</x-app-layout>
