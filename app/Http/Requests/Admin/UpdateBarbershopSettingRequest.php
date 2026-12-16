<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBarbershopSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        foreach (['opening_time', 'closing_time'] as $field) {
            $val = $this->input($field);
            if (is_string($val) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $val)) {
                $this->merge([$field => substr($val, 0, 5)]);
            }
        }

        foreach (['shop_name', 'address'] as $textField) {
            $val = $this->input($textField);
            if (is_string($val)) {
                $this->merge([$textField => trim(strip_tags($val))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'shop_name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)[0-9]{8,14}$/'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i'],
            'is_open' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'shop_name.required' => 'Nama barbershop wajib diisi.',
            'address.required' => 'Alamat barbershop wajib diisi.',
            'phone.required' => 'Nomor telepon barbershop wajib diisi.',
            'phone.regex' => 'Format nomor telepon barbershop tidak valid.',
            'opening_time.required' => 'Jam buka wajib diisi.',
            'opening_time.date_format' => 'Format jam buka harus HH:MM.',
            'closing_time.required' => 'Jam tutup wajib diisi.',
            'closing_time.date_format' => 'Format jam tutup harus HH:MM.',
        ];
    }
}
