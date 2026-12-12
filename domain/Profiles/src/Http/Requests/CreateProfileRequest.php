<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use Domain\Profiles\Data\CreateProfileData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new profile as the page's creation form sends it.
 */
final class CreateProfileRequest extends FormRequest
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
            'program' => [
                'required',
                'string',
                'max:32',
            ],
            'model' => [
                'required',
                'string',
                'max:64',
            ],
            'brief' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * The profile the form describes.
     */
    public function profile(): CreateProfileData
    {
        return CreateProfileData::from([...$this->validated()]);
    }
}
