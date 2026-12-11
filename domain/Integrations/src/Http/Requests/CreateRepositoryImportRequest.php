<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\IntegrationsStore;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The request that clones a repository of the account the address names into a new project.
 */
final class CreateRepositoryImportRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'repository' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * The repository the request asks to clone.
     */
    public function import(): CreateRepositoryImportData
    {
        return CreateRepositoryImportData::from($this->validated());
    }

    /**
     * The account the address names; not found when it does not exist.
     */
    public function record(): IntegrationAccount
    {
        return $this->store(IntegrationsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the account's id.
     */
    protected function routeParameter(): string
    {
        return 'integration';
    }
}
