<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\ActorResolver;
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
use Illuminate\Support\Collection;

/**
 * Finds the GitHub accounts Git may use for an agent and a repository, of those that every chat of the turn opens it to:
 * the one its project was connected with and no other, or else those projects use for it, then the newest.
 */
final readonly class GitAccountReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private WorkingProjectReader $projects,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private TurnChatReader $turns,
        private ChatAccountReader $chatAccounts,
    ) {}

    /**
     * The accounts for the repository, written owner/name, and why none may be used when there is one that could.
     */
    public function accountsFor(ContainerCaller $caller, string $repository): GitAccountChoice
    {
        $chats = $this->turns->chatsOfCaller($caller);
        $addresses = RepositoryAddress::on(IntegrationManifestData::GIT_HOST, $repository);

        if ($chats->offeringIds === []) {
            return new GitAccountChoice([]);
        }

        foreach ($addresses as $address) {
            foreach ($this->openAccountOfProject($caller->actorId, $chats, $address) as $account) {
                return new GitAccountChoice($this->approvedOnly($account), ofProject: new Some($account));
            }

            return $this->choiceAmong($this->accountsInOrder($address), $chats, $address);
        }

        return new GitAccountChoice([]);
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
        $chatIds = [...$chats->offeringIds, ...$chats->limitingIds];

        return $this->projects->projectOf($agentId)
            ->flatMap(static fn (string $projectId): Option => ProjectGithubAccount::query()
                ->forRepository($address->fullName())
                ->forProject($projectId)
                ->option())
            ->flatMap(static fn (ProjectGithubAccount $use): Option => $use->findAccount())
            ->filter($this->chatAccounts->opensIn($chatIds, ?, $address));
    }

    /**
     * The account alone while its user approved it for the service, and nothing otherwise.
     *
     * @param  IntegrationAccount  $account
     * @return list<IntegrationAccount>
     */
    private function approvedOnly(IntegrationAccount $account): array
    {
        return $this->services->find(IntegrationManifestData::GITHUB)
            ->map(static fn (IntegrationManifestData $service): array => IntegrationAccount::query()
                ->approvedFor($service)
                ->whereKey($account->id)
                ->get()
                ->values()
                ->all())
            ->getOrElse([]);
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
        $open = $accounts->filter($this->chatAccounts->opensIn($chats->offeringIds, ?, $address));
        $allowed = $open->filter($this->chatAccounts->opensIn($chats->limitingIds, ?, $address));

        if ($allowed->isNotEmpty()) {
            return new GitAccountChoice($allowed->values()->all());
        }

        if ($open->isNotEmpty()) {
            $refusal = IntegrationAccountRefused::heldBack($address->fullName());

            return GitAccountChoice::refused($refusal, $chats->limitingIds);
        }

        if ($accounts->contains($this->chatAccounts->isOnIn($chats->offeringIds, ?))) {
            $refusal = IntegrationAccountRefused::notListed($address->fullName());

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

            return new Some(IntegrationAccountRefused::needsAccountOf($owner->name(), $address->fullName()));
        }

        return Option::when($near->isNotEmpty(), IntegrationAccountRefused::notChosen());
    }

    /**
     * Every connected account of GitHub in the order they are tried.
     *
     * @param  RepositoryAddress  $address
     * @return Collection<int, IntegrationAccount>
     */
    private function accountsInOrder(RepositoryAddress $address): Collection
    {
        foreach ($this->services->find(IntegrationManifestData::GITHUB) as $service) {
            $uses = ProjectGithubAccount::query()->forRepository($address->fullName())->get();

            return IntegrationAccount::query()->approvedFor($service)->newestNumberFirst()->get()
                ->sortByDesc($uses->contains->isOf(?))
                ->values()
                ->toBase();
        }

        return new Collection();
    }

    /**
     * Whether a project uses the account for the repository.
     */
    private static function isOfProject(RepositoryAddress $address, IntegrationAccount $account): bool
    {
        return ProjectGithubAccount::query()->forRepository($address->fullName())->get()->contains->isOf($account);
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
