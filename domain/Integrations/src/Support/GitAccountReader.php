<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\ModelQuery;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\GitAccountChoice;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Finds the GitHub accounts Git may use for an agent and a repository, of those that every chat of the turn opens it to:
 * the one its project was connected with and no other, or else those projects use for it, then the newest.
 */
#[Scoped]
final readonly class GitAccountReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private WorkingProjectReader $projects,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private TurnChatReader $turns,
        private ChatAccountReader $chatAccounts,
        private ConnectedServerSource $servers,
        private ServiceSwitchReader $switches,
    ) {}

    /**
     * Whether the journal relays Git of the caller to the server of the repository: GitHub, and a server the chats of
     * its turn may know of. A key for one repository opens no other.
     */
    public function serves(ContainerCaller $caller, RepositoryAddress $address): bool
    {
        if (! $caller->isOpenedFor($address)) {
            return false;
        }

        if ($this->isUser($caller)) {
            return true;
        }

        $chats = $this->turns->chatsOfCaller($caller);

        return $address->isAtGithub() || in_array($address->host, $this->servers->serversIn($chats), true);
    }

    /**
     * The accounts for the repository, and why none may be used when there is one that could.
     */
    public function accountsFor(ContainerCaller $caller, RepositoryAddress $address): GitAccountChoice
    {
        if (! $caller->isOpenedFor($address)) {
            return new GitAccountChoice([]);
        }

        foreach ($this->switches->refusalForRepository($address) as $refusal) {
            return GitAccountChoice::refused($refusal);
        }

        if ($this->isUser($caller)) {
            $accounts = $this->userAccountsFor($caller->actorId, $address);

            return new GitAccountChoice(array_values(array_filter($accounts, $this->isPickedBy($caller, ?))));
        }

        $chats = $this->turns->chatsOfCaller($caller);

        if ($chats->offeringIds === []) {
            return new GitAccountChoice([]);
        }

        foreach ($this->openAccountOfProject($caller->actorId, $chats, $address) as $account) {
            return new GitAccountChoice($this->connectedOnly($account), ofProject: new Some($account));
        }

        return $this->choiceAmong($this->accountsInOrder($address), $chats, $address);
    }

    /**
     * The accounts of the user themselves for the repository.
     *
     * @param  string  $userId
     * @param  RepositoryAddress  $address
     * @return list<IntegrationAccount>
     */
    private function userAccountsFor(string $userId, RepositoryAddress $address): array
    {
        return $this->accountsInOrder($address)
            ->filter(static fn (IntegrationAccount $account): bool => $account->actor_id === $userId)
            ->values()
            ->all();
    }

    /**
     * Whether the caller reads with this account: any account, unless the key names one.
     */
    private function isPickedBy(ContainerCaller $caller, IntegrationAccount $account): bool
    {
        return $caller->onlyAccount->filterNot(static fn (string $id): bool => $id === $account->id)->isEmpty();
    }

    /**
     * Whether a user of the journal reads, and no agent.
     */
    private function isUser(ContainerCaller $caller): bool
    {
        return new UserActorType()->includes($this->actors->actorOf($caller->actorId));
    }

    /**
     * The account the project of the agent was connected with, while every chat of the turn opens the repository to it.
     *
     * @param  string  $agentId
     * @param  TurnChats  $chats
     * @param  RepositoryAddress  $address
     * @return Option<IntegrationAccount>
     */
    private function openAccountOfProject(string $agentId, TurnChats $chats, RepositoryAddress $address): Option
    {
        $chatIds = $chats->allIds();

        return $this->projects->projectOf($agentId)
            ->flatMap(static fn (string $projectId): Option => ProjectGithubAccount::query()
                ->forRepository($address)
                ->forProject($projectId)
                ->option())
            ->flatMap(static fn (ProjectGithubAccount $use): Option => $use->findAccount())
            ->filter(static fn (IntegrationAccount $account): bool => $account->isOnServerOf($address))
            ->filter($this->chatAccounts->narrowedTo($chats->limit)->opensIn($chatIds, ?, $address));
    }

    /**
     * The account alone while Git can sign in with it, and nothing otherwise.
     *
     * @param  IntegrationAccount  $account
     * @return list<IntegrationAccount>
     */
    private function connectedOnly(IntegrationAccount $account): array
    {
        if ($account->givesGitAccess()) {
            return [$account];
        }

        return [];
    }

    /**
     * Those of the accounts that every chat of the turn opens the repository to, and else why none may.
     *
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @param  TurnChats  $chats
     * @param  RepositoryAddress  $address
     * @return GitAccountChoice
     */
    private function choiceAmong(Collection $accounts, TurnChats $chats, RepositoryAddress $address): GitAccountChoice
    {
        $listed = $accounts->filter(
            static fn (IntegrationAccount $account): bool => $chats->limit->allows($account->id),
        );

        foreach ($accounts->diff($listed)->filter($this->chatAccounts->isOnIn($chats->offeringIds, ?)) as $closed) {
            if ($listed->isEmpty()) {
                return GitAccountChoice::refused(IntegrationAccountRefused::notOnList($closed->displayName()));
            }
        }

        $accounts = $listed;
        $narrowed = $this->chatAccounts->narrowedTo($chats->limit);
        $open = $accounts->filter($narrowed->opensIn($chats->offeringIds, ?, $address));
        $allowed = $open->filter($narrowed->opensIn($chats->limitingIds, ?, $address));

        if ($allowed->isNotEmpty()) {
            return new GitAccountChoice($allowed->values()->all());
        }

        if ($open->isNotEmpty()) {
            $refusal = IntegrationAccountRefused::heldBack($address->displayName());

            return GitAccountChoice::refused($refusal, $chats->limitingIds);
        }

        if ($accounts->contains($this->chatAccounts->isOnIn($chats->offeringIds, ?))) {
            $refusal = IntegrationAccountRefused::notListed($address->displayName());

            return GitAccountChoice::refused($refusal, [...$chats->offeringIds, ...$chats->limitingIds]);
        }

        return new GitAccountChoice([], $this->refusalAmong($accounts, $chats, $address));
    }

    /**
     * Why no account is on in the chats the work began in; none when nobody there has one.
     *
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @param  TurnChats  $chats
     * @param  RepositoryAddress  $address
     * @return Option<IntegrationAccountRefused>
     */
    private function refusalAmong(Collection $accounts, TurnChats $chats, RepositoryAddress $address): Option
    {
        $near = $accounts->filter($this->isOfWriterIn($chats, ?));

        foreach ($accounts->diff($near)->filter(self::isOfProject($address, ?)) as $account) {
            $owner = $this->actors->actorOf($account->owner_actor_id);

            return new Some(IntegrationAccountRefused::needsAccountOf($owner->name(), $address->displayName()));
        }

        return Option::fromValue($near->first())->map(
            static fn (IntegrationAccount $account): IntegrationAccountRefused => IntegrationAccountRefused::notChosen(
                $account->service_name,
            ),
        );
    }

    /**
     * Every connected account on the server of the repository, in the order they are tried.
     *
     * @param  RepositoryAddress  $address
     * @return Collection<int, IntegrationAccount>
     */
    private function accountsInOrder(RepositoryAddress $address): Collection
    {
        $uses = ProjectGithubAccount::query()->forRepository($address)->get();

        return $this->connectedAt($address)
            ->newestNumberFirst()
            ->get()
            ->filter(static fn (IntegrationAccount $account): bool => $account->isOnServerOf($address))
            ->sortByDesc($uses->contains->isOf(?))
            ->values()
            ->toBase();
    }

    /**
     * The connected accounts of the service that keeps the repository: those of GitHub that its file still grants, and
     * otherwise those of a Git server.
     *
     * @param  RepositoryAddress  $address
     * @return ModelQuery<IntegrationAccount>
     */
    private function connectedAt(RepositoryAddress $address): ModelQuery
    {
        if ($address->isAtGithub()) {
            return IntegrationAccount::query()->approvedFor($this->services->github());
        }

        return IntegrationAccount::query()->onGitServers()->onServer($address->host);
    }

    /**
     * Whether a project uses the account for the repository.
     */
    private static function isOfProject(RepositoryAddress $address, IntegrationAccount $account): bool
    {
        return ProjectGithubAccount::query()->forRepository($address)->get()->contains->isOf($account);
    }

    /**
     * Whether the user of the account may write in a chat the work began in.
     */
    private function isOfWriterIn(TurnChats $chats, IntegrationAccount $account): bool
    {
        $user = $this->actors->actorOf($account->owner_actor_id);

        return $this->inboxes->exists(InboxFilters::writableBy($user)->only($chats->offeringIds));
    }
}
