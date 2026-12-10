<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The repository the owner picked to add as a project: its GitHub id and its owner/name.
 *
 * @deprecated
 */
#[Scoped]
final class ImportGithubRepositoryRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'repositoryId' => [
                'required',
                'string',
                'regex:/^[0-9]{1,20}$/',
            ],
            'fullName' => [
                'required',
                'string',
                'max:200',
                'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/',
            ],
        ];
    }

    public function repositoryId(): string
    {
        return $this->string('repositoryId')->toString();
    }

    public function fullName(): string
    {
        return $this->string('fullName')->toString();
    }
}
