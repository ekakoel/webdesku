<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tambah Tautan</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl sm:px-6">
            <form class="bg-white p-6 shadow sm:rounded" method="POST" action="{{ route('admin.related-links.store') }}">
                @include('admin.related-links._form', ['submitLabel' => 'Simpan Tautan'])
            </form>
        </div>
    </div>
</x-app-layout>
