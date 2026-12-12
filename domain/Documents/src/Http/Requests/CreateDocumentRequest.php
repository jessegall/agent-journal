<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use Domain\Documents\Data\CreateDocumentData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new document as the page's creation form sends it.
 */
final class CreateDocumentRequest extends FormRequest
{
    /**
     * Every field of the form is filled in.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:200',
            ],
            'abstract' => [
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
     * The document the form describes.
     */
    public function document(): CreateDocumentData
    {
        return CreateDocumentData::from([...$this->validated()]);
    }
}
