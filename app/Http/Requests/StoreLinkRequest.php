<?php

namespace App\Http\Requests;

use App\Models\Link;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLinkRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'slug' => ['nullable', ...self::slugRules()],
        ];
    }

    /**
     * Slug rules shared by store and update.
     *
     * @return array<mixed>
     */
    public static function slugRules(?Link $ignore = null): array
    {
        return [
            'string',
            'min:3',
            'max:32',
            'regex:/^[a-z0-9-]+$/',
            Rule::notIn(Link::RESERVED_SLUGS),
            Rule::unique('links', 'slug')->ignore($ignore),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'The slug may only contain lowercase letters, numbers and dashes.',
            'slug.not_in' => 'This slug is reserved.',
            'slug.unique' => 'This slug is already taken.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug');

        if (is_string($slug)) {
            $this->merge(['slug' => strtolower(trim($slug))]);
        }
    }
}
