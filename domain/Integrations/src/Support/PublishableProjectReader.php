<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Projects\Contracts\ProjectContract;

/**
 * Finds the projects that can be published to a new repository, and the accounts that can hold one.
 */
final readonly class PublishableProjectReader
{
    public function __construct(
        private RepositoryProjectReader $projects,
        private IntegrationRegistry $services,
    ) {}

    /**
     * The project with the id, while it can be published and is not being published now.
     *
     * @param  string  $projectId
     * @return Option<ProjectContract>
     */
    public function find(string $projectId): Option
    {
        return $this->projects->find($projectId)->filter(self::isPublishable(...));
    }

    /**
     * The connected GitHub accounts that give Git access, newest first.
     *
     * @return list<IntegrationAccount>
     */
    public function githubAccounts(): array
    {
        return $this->services->find(IntegrationManifestData::GITHUB)->map(self::accountsOf(...))->getOrElse([]);
    }

    /**
     * The connected accounts the service's file grants, newest first.
     *
     * @param  IntegrationManifestData  $service
     * @return list<IntegrationAccount>
     */
    private static function accountsOf(IntegrationManifestData $service): array
    {
        return IntegrationAccount::query()->approvedFor($service)->latest()->get()->values()->all();
    }

    /**
     * Whether the project can be published and is not being published now.
     */
    private static function isPublishable(ProjectContract $project): bool
    {
        return $project->isPublishable() && RepositoryPublication::query()->runningFor($project->id)->doesntExist();
    }
}
