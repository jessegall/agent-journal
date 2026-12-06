<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which record type to list the candidate sets of.
 */
#[Scoped]
final class AutoAssignmentCandidatesRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['assignableType' => [
            'required',
            'string',
            'max:100',
        ]];
    }

    public function assignableType(): string
    {
        return $this->string('assignableType')->toString();
    }
}
