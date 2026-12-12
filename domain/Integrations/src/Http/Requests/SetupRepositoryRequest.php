<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The repository the setup's picker chose, as owner/name.
 */
final class SetupRepositoryRequest extends FormRequest
{
    /**
     * The repository is owner/name.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'repository' => [
                'required',
                'string',
                'max:200',
                'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/',
            ],
        ];
    }

    /**
     * The repository chosen.
     */
    public function repository(): string
    {
        return (string) $this->validated('repository');
    }
}
