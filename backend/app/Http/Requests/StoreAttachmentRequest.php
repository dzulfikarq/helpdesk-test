<?php

namespace App\Http\Requests;

use Closure;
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
            'file' => [
                'bail',
                'required',
                File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(5120),
                'extensions:jpg,jpeg,png,pdf',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $name = $value->getClientOriginalName();
                    if (mb_strlen($name) > 255 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
                        $fail('The file name must be at most 255 characters and contain no control characters.');
                    }
                },
            ],
        ];
    }
}
