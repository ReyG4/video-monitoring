<?php

namespace App\Http\Requests;

use App\Enums\VideoPlatform;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVideoLinkRequest extends FormRequest
{
    /**
     * Hak akses dicek di controller lewat Gate, jadi di sini selalu true.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'platform' => ['required', Rule::enum(VideoPlatform::class)],
            'url' => [
                'required',
                'string',
                'max:500',
                'url',
                function (string $attribute, mixed $value, Closure $fail) {
                    $platform = VideoPlatform::tryFrom((string) $this->input('platform'));

                    if ($platform !== null && ! $platform->matches((string) $value)) {
                        $fail('Link harus diawali https:// dan sesuai dengan platform '.$platform->label().'.');
                    }
                },
            ],
        ];
    }
}