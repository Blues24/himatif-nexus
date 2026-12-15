<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasKegiatanValidation;
use App\Models\Kegiatan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KegiatanStoreRequest extends FormRequest
{
    use HasKegiatanValidation;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Kegiatan::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return static::getKegiatanRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return static::getKegiatanMessages();
    }

    public function prepareForValidation(): void
    {
        $this->prepareForKegiatanValidation();
    }
}
