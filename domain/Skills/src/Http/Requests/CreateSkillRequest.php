<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Requests;

use Domain\Skills\Data\CreateSkillData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new skill as the page's creation form sends it.
 */
final class CreateSkillRequest extends FormRequest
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
            'description' => [
                'required',
                'string',
                'max:400',
            ],
            'body' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * The skill the form describes.
     */
    public function skill(): CreateSkillData
    {
        return CreateSkillData::from([...$this->validated()]);
    }
}
