<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'stock_id' => ['required', 'integer', 'exists:stocks,id'],
            'lots' => ['required', 'integer', 'min:1', 'max:10000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'stock_id.required' => 'Pilih saham terlebih dahulu.',
            'stock_id.exists' => 'Saham tidak ditemukan.',
            'lots.required' => 'Jumlah lot wajib diisi.',
            'lots.integer' => 'Jumlah lot harus berupa bilangan bulat.',
            'lots.min' => 'Minimal 1 lot.',
            'lots.max' => 'Jumlah lot terlalu besar.',
        ];
    }
}
