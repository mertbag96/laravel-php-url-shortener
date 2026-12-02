<?php

namespace App\Http\Requests;

use App\Models\Link;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateLinkRequest extends StoreLinkRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Link $link */
        $link = $this->route('link');

        return [
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'slug' => ['required', ...self::slugRules($link)],
        ];
    }
}
