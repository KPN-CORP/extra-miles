<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    public const MAX_UPLOADS = 10;

    /**
     * Access is already gated by the `permission:viewmenubanner` route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Create takes several images at once (one banner each); update edits a
     * single banner and only optionally replaces its image.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

        // An SPA path or an absolute http(s) URL -- never javascript: and the like,
        // since the SPA hands this value to the router or window.open.
        $link = ['nullable', 'string', 'max:500', 'regex:#^(/(?!/)|https?://)#i'];

        if ($this->isMethod('post')) {
            return [
                'images' => ['required', 'array', 'min:1', 'max:'.self::MAX_UPLOADS],
                'images.*' => array_merge(['required'], $image),
                'link_url' => $link,
                'is_visible' => ['nullable', 'boolean'],
            ];
        }

        return [
            'title' => ['required', 'string', 'max:150'],
            'image' => array_merge(['nullable'], $image),
            'link_url' => $link,
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_visible' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'link_url.regex' => __('The link must start with "/" (an app page) or with http:// or https://.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_visible' => $this->boolean('is_visible'),
        ]);
    }
}
