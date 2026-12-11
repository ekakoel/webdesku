@csrf
@php
    $isEdit = $item->exists;
    $isSelf = $isSelf ?? false;
@endphp

@if ($errors->any())
    <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nama</label>
        <input id="name" name="name" maxlength="255" required value="{{ old('name', $item->name) }}" class="mt-1 block w-full rounded-md border-gray-300">
        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
        <input id="email" name="email" type="email" maxlength="255" required value="{{ old('email', $item->email) }}" autocomplete="off" class="mt-1 block w-full rounded-md border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Email dipakai untuk login.</p>
        @error('email')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
        @if ($isSelf)
            <input type="hidden" name="role" value="{{ $item->role }}">
            <p class="mt-1 text-sm text-gray-800">{{ $item->roleLabel() }}</p>
            <p class="mt-1 text-xs text-gray-500">Anda tidak dapat mengubah role akun Anda sendiri.</p>
        @else
            <select id="role" name="role" required class="mt-1 block w-full rounded-md border-gray-300 sm:w-64">
                @foreach ($roleOptions as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $item->role) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        @error('role')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if ($isEdit)
        <div>
            <span class="block text-sm font-medium text-gray-700">Status</span>
            @if ($isSelf)
                <input type="hidden" name="is_active" value="1">
                <p class="mt-1 text-sm text-gray-800">Aktif</p>
                <p class="mt-1 text-xs text-gray-500">Anda tidak dapat menonaktifkan akun Anda sendiri.</p>
            @else
                <label class="mt-1 inline-flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))>
                    <span class="text-sm text-gray-700">Aktif (dapat login)</span>
                </label>
                <p class="mt-1 text-xs text-gray-500">User nonaktif tidak dapat login dan sesi yang sedang berjalan langsung diputus.</p>
            @endif
            @error('is_active')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">{{ $isEdit ? 'Password Baru' : 'Password' }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" @required(! $isEdit) class="mt-1 block w-full rounded-md border-gray-300">
            @if ($isEdit)
                <p class="mt-1 text-xs text-gray-500">Kosongkan jika tidak ingin mengubah password.</p>
            @endif
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Ulangi Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $isEdit) class="mt-1 block w-full rounded-md border-gray-300">
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white">{{ $submitLabel }}</button>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
    </div>
</div>
