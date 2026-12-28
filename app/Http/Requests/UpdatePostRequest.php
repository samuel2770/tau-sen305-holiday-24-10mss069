<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'category_id' => [$presence, 'integer', 'exists:categories,id'],
            'title' => [$presence, 'string', 'min:3', 'max:255'],
            'body' => [$presence, 'string', 'min:10'],
            'status' => [$presence, Rule::in([Post::STATUS_DRAFT, Post::STATUS_PUBLISHED])],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }
}
