<?php

namespace App\Http\Requests;

use App\Rules\SafeLinkUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreRelatedLinkRequest extends FormRequest
{
    /**
     * Akses sudah dibatasi oleh middleware grup route admin
     * (auth, verified, role, admin.permission -> config/permissions.php).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:500', new SafeLinkUrl],
            'open_in_new_tab' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'label' => 'nama tautan',
            'url' => 'link tujuan',
            'open_in_new_tab' => 'buka di tab baru',
            'sort_order' => 'urutan',
            'is_active' => 'status aktif',
        ];
    }

    /**
     * @return array{label: string, url: string, open_in_new_tab: bool, sort_order: int, is_active: bool}
     */
    public function linkData(): array
    {
        return [
            'label' => $this->validated('label'),
            'url' => $this->validated('url'),
            'open_in_new_tab' => $this->boolean('open_in_new_tab'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => Str::squish((string) $this->input('label')),
            'url' => trim((string) $this->input('url')),
        ]);
    }
}
