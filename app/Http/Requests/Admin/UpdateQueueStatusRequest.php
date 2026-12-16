<?php

namespace App\Http\Requests\Admin;

use App\Models\Queue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQueueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    Queue::STATUS_CALLED,
                    Queue::STATUS_SERVING,
                    Queue::STATUS_COMPLETED,
                    Queue::STATUS_SKIPPED,
                    Queue::STATUS_CANCELLED,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status tujuan wajib dipilih.',
            'status.in' => 'Status antrean tidak valid.',
        ];
    }
}
