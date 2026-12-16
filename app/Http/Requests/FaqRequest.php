<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question'         => ['required', 'string', 'max:255'],
            'answer'           => ['required', 'string'],
            'render_page_slug' => ['nullable', 'string', 'max:255'],
            'category'         => ['nullable', 'string', 'max:100'],
            'subcategory'      => ['nullable', 'string', 'max:100'],
            'view_order'       => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'is_published'     => ['boolean'],
            'is_featured'      => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'is_featured'  => $this->boolean('is_featured'),
        ]);
    }
}
