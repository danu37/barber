<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreQueueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('whatsapp') && is_string($this->input('whatsapp'))) {
            $cleanedWhatsapp = preg_replace('/[\s\-\.]/', '', $this->input('whatsapp'));
            $this->merge([
                'whatsapp' => $cleanedWhatsapp,
            ]);
        }

        if ($this->has('name') && is_string($this->input('name'))) {
            $cleanName = trim(strip_tags($this->input('name')));
            $this->merge([
                'name' => $cleanName,
            ]);
        }

        if ($this->has('address') && is_string($this->input('address'))) {
            $cleanAddress = trim(strip_tags($this->input('address')));
            $this->merge([
                'address' => $cleanAddress !== '' ? $cleanAddress : null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'whatsapp' => [
                'required',
                'string',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/',
            ],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal terdiri dari 2 karakter.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'address.max' => 'Alamat maksimal 500 karakter.',
        ];
    }
}
