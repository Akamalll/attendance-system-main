<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class FinishTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'finished_at' => ['required', 'date'],
            'finished_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'finished_at.required' => 'Tanggal selesai wajib diisi.',
            'finished_at.date' => 'Tanggal selesai tidak valid.',
            'finished_note.max' => 'Catatan selesai tidak boleh lebih dari 2000 karakter.',
        ];
    }
}
