<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new script as the page's creation form sends it.
 */
final class CreateScriptRequest extends FormRequest
{
    /**
     * Every field of the form is filled in.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:120',
            ],
            'source' => [
                'required',
                'string',
                'max:20000',
            ],
        ];
    }

    /**
     * The script the form describes.
     */
    public function script(): CreateScriptData
    {
        return CreateScriptData::from([...$this->validated()]);
    }
}
