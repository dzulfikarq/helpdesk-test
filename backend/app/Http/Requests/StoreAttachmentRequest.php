<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('ticket'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(5120), 'extensions:jpg,jpeg,png,pdf'],
        ];
    }
}
