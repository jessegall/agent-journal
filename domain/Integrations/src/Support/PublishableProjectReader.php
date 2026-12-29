<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Projects\Contracts\ProjectContract;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the projects that can be published to a new repository, and the accounts that can hold one.
 */
#[Scoped]
final readonly class PublishableProjectReader
{
    public function __construct(
        private RepositoryProjectReader $projects,
        private VersionControlFinder $services,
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
     * The connected accounts of the actor a repository can be made with, newest first.
     *
     * @param  Actor  $actor
     * @return list<IntegrationAccount>
     */
    public function accountsOf(Actor $actor): array
    {
        $providers = $this->services->creatingProviders();

        return IntegrationAccount::query()
            ->forActor($actor->actorId())
            ->newestNumberFirst()
            ->get()
            ->filter(static fn (IntegrationAccount $account): bool => (
                $account->canPublish() && in_array($account->provider, $providers, true)
            ))
            ->values()
            ->all();
    }

    /**
     * Those of them at GitHub.
     *
     * @param  Actor  $actor
     * @return list<IntegrationAccount>
     */
    public function githubAccountsOf(Actor $actor): array
    {
        return array_values(array_filter(
            $this->accountsOf($actor),
            static fn (IntegrationAccount $account): bool => $account->isOfGithub(),
        ));
    }

    /**
     * The service all of the accounts are of, as a user reads it; none when they are of several.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @return Option<string>
     */
    public function serviceOf(array $accounts): Option
    {
        $names = array_values(array_unique(array_map(
            static fn (IntegrationAccount $account): string => $account->service_name,
            $accounts,
        )));

        return Option::when(count($names) === 1, static fn (): string => $names[0]);
    }

    /**
     * What publishing with one of the accounts is called: with the service when all are of the same one.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @return string
     */
    public function publishLabelFor(array $accounts): string
    {
        return $this->serviceOf($accounts)
            ->map(static fn (string $service): string => __('integrations.publish_form.label_with_service', [
                'service' => $service,
            ]))
            ->getOrElse(__('integrations.publish_form.label'));
    }

    /**
     * Whether one of the accounts is at a service where a project can go to a group.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @return bool
     */
    public function hasGroups(array $accounts): bool
    {
        return array_any(
            $accounts,
            fn (IntegrationAccount $account): bool => $this->services->createsInGroupsAt($account->provider),
        );
    }

    /**
     * Whether the project can be published and is not being published now.
     */
    private static function isPublishable(ProjectContract $project): bool
    {
        return $project->isPublishable() && RepositoryPublication::query()->runningFor($project->id)->doesntExist();
    }
}
