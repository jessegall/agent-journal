<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\GitAccountChoice;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Finds the GitHub accounts Git may use for an agent and a repository: the one its project was given for it and no
 * other, or else those of the users it shares a chat with, the ones they chose for the repository first.
 */
final readonly class GitAccountReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private WorkingProjectReader $projects,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private ChatGithubAccountReader $chatAccounts,
        private TurnChatReader $turns,
        private ChatLimits $limits,
    ) {}

    /**
     * The accounts for the repository, written owner/name; none while GitHub is not offered or nobody near connected it.
     */
    public function accountsFor(ContainerCaller $caller, string $repository): GitAccountChoice
    {
        $agent = $this->actors->actorOf($caller->actorId);

        foreach ($this->services->find(IntegrationManifestData::GITHUB) as $service) {
            $chosen = $this->chatAccounts->accountOf($caller)->orElse($this->accountOfProject($agent, $repository));

            foreach ($chosen as $account) {
                $approved = $this->allowedOf(self::approvedOnly($account, $service), $caller);

                return new GitAccountChoice($approved, new Some($account));
            }

            return new GitAccountChoice(
                $this->allowedOf($this->accountsNear($agent, $repository, $service), $caller),
            );
        }

        return new GitAccountChoice([]);
    }

    /**
     * The account the project the agent works in was given for the repository.
     *
     * @param  Actor  $agent
     * @param  string  $repository
     * @return Option<IntegrationAccount>
     */
    private function accountOfProject(Actor $agent, string $repository): Option
    {
        foreach ($this->projects->projectOf($agent->actorId()) as $projectId) {
            $chosen = ProjectGithubAccount::query()->forRepository($repository)->forProject($projectId)->option();

            return $chosen->flatMap(static fn (ProjectGithubAccount $kept): Option => $kept->findAccount());
        }

        return new None();
    }

    /**
     * Those of the accounts that every other chat which reached the turn allows.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @param  ContainerCaller  $caller
     * @return list<IntegrationAccount>
     */
    private function allowedOf(array $accounts, ContainerCaller $caller): array
    {
        $limitingIds = $this->turns->chatsOfCaller($caller)->limitingIds;

        return array_values(array_filter($accounts, $this->limits->allow(?, $limitingIds)));
    }

    /**
     * The account alone while its user approved it for the service, and nothing otherwise.
     *
     * @param  IntegrationAccount  $account
     * @param  IntegrationManifestData  $service
     * @return list<IntegrationAccount>
     */
    private static function approvedOnly(IntegrationAccount $account, IntegrationManifestData $service): array
    {
        return IntegrationAccount::query()->approvedFor($service)->whereKey($account->id)->get()->values()->all();
    }

    /**
     * The accounts of the users who write in a chat with the agent, the newest first after those a project uses for the
     * repository.
     *
     * @param  Actor  $agent
     * @param  string  $repository
     * @param  IntegrationManifestData  $service
     * @return list<IntegrationAccount>
     */
    private function accountsNear(Actor $agent, string $repository, IntegrationManifestData $service): array
    {
        $accounts = IntegrationAccount::query()->approvedFor($service)->newestNumberFirst()->get();
        $userIds = $accounts->pluck('actor_id')->unique()->filter($this->sharesChat($agent, ?))->all();
        $chosen = ProjectGithubAccount::query()->forRepository($repository)->get();

        return $accounts->whereIn('actor_id', $userIds)
            ->sortByDesc(static fn (IntegrationAccount $account): bool => $chosen->contains->isOf($account))
            ->values()
            ->all();
    }

    /**
     * Whether the agent is in a chat the user may write in; one who only reads along lends no account.
     */
    private function sharesChat(Actor $agent, string $userId): bool
    {
        $filters = InboxFilters::writableBy($this->actors->actorOf($userId))->alsoWith($agent)->limit(1);

        return $this->inboxes->exists($filters);
    }
}
