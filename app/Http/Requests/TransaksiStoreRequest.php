<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransaksiStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'produk_id' => ['required', 'integer', 'exists:produk,produk_id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
