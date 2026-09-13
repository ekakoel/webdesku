@csrf
<script>document.addEventListener('DOMContentLoaded', () => document.querySelector('[name="name"]')?.setAttribute('placeholder', 'Contoh: Banjar Tengah'));</script>
@if ($errors->any())
    <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif
<div class="space-y-5"><div><label class="block text-sm font-medium">Nama Banjar</label><input class="mt-1 block w-full rounded-md border-gray-300" name="name" maxlength="120" required value="{{ old('name', $item->name) }}">@error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div><label class="inline-flex gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))> Aktif digunakan</label><div><button class="rounded bg-blue-700 px-4 py-2 text-white">{{ $submitLabel }}</button> <a href="{{ route('admin.village-hamlets.index') }}">Batal</a></div></div>
