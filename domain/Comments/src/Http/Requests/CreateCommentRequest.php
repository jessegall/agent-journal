<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Requests;

use Domain\Comments\Data\CreateCommentData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request that writes a comment on the record its address names, answering a comment when it names one.
 */
final class CreateCommentRequest extends FormRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:4000'],
            'record' => ['required', 'string', 'max:64'],
            'answersCommentId' => ['sometimes', 'string', 'size:26'],
        ];
    }

    /**
     * The comment the request writes.
     */
    public function comment(): CreateCommentData
    {
        return CreateCommentData::from($this->validated());
    }
}
