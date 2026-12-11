<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ubah User</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl sm:px-6">
            <form class="bg-white p-6 shadow sm:rounded" method="POST" action="{{ route('admin.users.update', $item) }}">
                @method('PUT')
                @include('admin.users._form', ['submitLabel' => 'Perbarui User'])
            </form>
        </div>
    </div>
</x-app-layout>
