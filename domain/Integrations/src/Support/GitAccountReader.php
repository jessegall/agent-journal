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
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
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
        private ChatAccountReader $onInChats,
    ) {}

    /**
     * The accounts for the repository, written owner/name; none while GitHub is not offered or nobody near connected it.
     */
    public function accountsFor(ContainerCaller $caller, string $repository): GitAccountChoice
    {
        $agent = $this->actors->actorOf($caller->actorId);
        $chats = $this->turns->chatsOfCaller($caller);

        foreach (RepositoryAddress::on(IntegrationManifestData::GIT_HOST, $repository) as $address) {
            return $this->choiceFor($agent, $chats, $caller, $address);
        }

        return new GitAccountChoice([]);
    }

    /**
     * The accounts for the repository at the address, for an agent whose turn counts for the chats.
     */
    private function choiceFor(
        Actor $agent,
        TurnChats $chats,
        ContainerCaller $caller,
        RepositoryAddress $address,
    ): GitAccountChoice {
        $repository = $address->fullName();

        foreach ($this->services->find(IntegrationManifestData::GITHUB) as $service) {
            foreach ($this->chatAccounts->chosenOf($caller) as $account) {
                return $this->choiceAmong(self::approvedOnly($account, $service), $chats, $address, new Some($account));
            }

            foreach ($this->accountOfProject($agent, $repository) as $account) {
                return $this->choiceOfProject($account, $service, $chats, $address);
            }

            return $this->choiceAmong($this->accountsNear($agent, $repository, $service), $chats, $address);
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
     * Those of the accounts that every chat of the turn opens the repository to, and why none may when there is one.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @param  TurnChats  $chats
     * @param  RepositoryAddress  $address
     * @param  Option<IntegrationAccount>  $chosen  the account a user chose in the chat
     * @return GitAccountChoice
     */
    private function choiceAmong(
        array $accounts,
        TurnChats $chats,
        RepositoryAddress $address,
        Option $chosen = new None(),
    ): GitAccountChoice {
        if ($accounts === [] || $chats->offeringIds === []) {
            return new GitAccountChoice([], $chosen);
        }

        $on = array_values(array_filter($accounts, $this->onInChats->isOnIn($chats->offeringIds, ?)));
        $open = array_values(array_filter($on, $this->onInChats->opensIn($chats->offeringIds, ?, $address)));
        $allowed = array_values(array_filter($open, $this->onInChats->opensIn($chats->limitingIds, ?, $address)));

        return match (true) {
            $allowed !== [] => new GitAccountChoice($allowed, $chosen),
            $open !== [] => GitAccountChoice::refused(IntegrationAccountRefused::heldBack()),
            $on !== [] => GitAccountChoice::refused(IntegrationAccountRefused::notListed($address->fullName())),
            default => GitAccountChoice::refused(IntegrationAccountRefused::notChosen()),
        };
    }

    /**
     * The account the project was given, unless a chat of the turn closes the repository to it: by what a user set there,
     * or as a chat that reached the turn later.
     */
    private function choiceOfProject(
        IntegrationAccount $account,
        IntegrationManifestData $service,
        TurnChats $chats,
        RepositoryAddress $address,
    ): GitAccountChoice {
        if ($this->onInChats->isClosedByChoice($chats->offeringIds, $account, $address)) {
            return GitAccountChoice::refused(IntegrationAccountRefused::notListed($address->fullName()));
        }

        if (! $this->onInChats->opensIn($chats->limitingIds, $account, $address)) {
            return GitAccountChoice::refused(IntegrationAccountRefused::heldBack());
        }

        return new GitAccountChoice(self::approvedOnly($account, $service), new Some($account));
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
        $userIds = $accounts->pluck('owner_actor_id')->unique()->filter($this->sharesChat($agent, ?))->all();
        $chosen = ProjectGithubAccount::query()->forRepository($repository)->get();

        return $accounts->whereIn('owner_actor_id', $userIds)
            ->sortByDesc($chosen->contains->isOf(?))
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
