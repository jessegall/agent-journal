<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Override;

/**
 * The repository the setup confirms, with the branch and commit its preview showed.
 */
final class ConfirmRepositoryRequest extends SetupRepositoryRequest
{
    /**
     * The repository is owner/name; the commit is a full Git commit.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'branch' => [
                'required',
                'string',
                'max:250',
            ],
            'commit' => [
                'required',
                'string',
                'regex:/^([0-9a-f]{40}|[0-9a-f]{64})$/',
            ],
        ];
    }

    /**
     * The branch the preview showed.
     */
    public function branch(): string
    {
        return (string) $this->validated('branch');
    }

    /**
     * The commit the preview showed.
     */
    public function commit(): string
    {
        return (string) $this->validated('commit');
    }
}
