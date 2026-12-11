<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! ($this->user()?->can('manage-users') ?? false)) {
            return false;
        }

        // Super admin tersembunyi: balas 404 sebelum validasi berjalan agar
        // keberadaannya tidak terungkap.
        abort_unless(
            User::query()->visibleTo($this->user())->whereKey($this->route('user')?->getKey())->exists(),
            404
        );

        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');
        $allowedRoles = array_keys(User::assignableRolesFor($this->user()));

        // Role lama yang tidak dapat diberikan lagi (mis. "public") tetap sah
        // selama tidak diubah.
        if (! in_array($target->role, $allowedRoles, true)) {
            $allowedRoles[] = $target->role;
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($target->getKey())],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'role' => 'role',
            'is_active' => 'status aktif',
            'password' => 'password baru',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }
}
