<?php

declare(strict_types=1);

namespace Domain\Autofill\Http\Requests;

use Domain\Autofill\Data\CreateDraftData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A creation dialog's sentence for an agent to draft from, with the dialog's name and fields.
 */
final class CreateDraftRequest extends FormRequest
{
    /**
     * The dialog's name, the sentence and the fields' names and labels a draft needs.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'dialog' => [
                'required',
                'string',
                'max:120',
            ],
            'sentence' => [
                'required',
                'string',
                'max:2000',
            ],
            'fields' => [
                'required',
                'array',
            ],
            'fields.*.name' => [
                'required',
                'string',
                'max:64',
            ],
            'fields.*.label' => [
                'required',
                'string',
                'max:120',
            ],
        ];
    }

    /**
     * The draft the request asks for.
     */
    public function draft(): CreateDraftData
    {
        return CreateDraftData::from($this->validated());
    }
}
