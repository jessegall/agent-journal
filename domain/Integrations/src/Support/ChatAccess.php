<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Git\RepositoryAddress;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Permits an agent to open a key that every chat its turn counts for allows, as they allow it at that moment.
 */
#[Scoped]
final readonly class ChatAccess
{
    public function __construct(
        private GitAccountReader $gitAccounts,
        private ChatGithubAccountReader $chatAccounts,
        private ChatOwnerAccountReader $ownerAccounts,
        private OfferedActionReader $offers,
        private ChatAccountReader $onInChats,
        private TurnChatReader $turns,
        private Dispatcher $jobs,
    ) {}

    /**
     * The permit to read or push the repository with the account.
     *
     * @param  ContainerCaller  $caller
     * @param  RepositoryAddress  $address
     * @param  string  $accountId
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when the turn may not use the account for it
     */
    public function permitForRepository(
        ContainerCaller $caller,
        RepositoryAddress $address,
        string $accountId,
    ): KeyPermit {
        $allowed = $this->gitAccounts->accountsFor($caller, $address)->find($accountId);

        return KeyPermit::of($allowed->getOrThrow(IntegrationAccountRefused::unavailable()));
    }

    /**
     * The permit to call GitHub with the account of the chat.
     *
     * @param  ContainerCaller  $caller
     * @param  string  $accountId
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when the turn may not use the account
     */
    public function permitForGithub(ContainerCaller $caller, string $accountId): KeyPermit
    {
        $allowed = $this->chatAccounts->accountOf($caller)
            ->filter(static fn (IntegrationAccount $found): bool => $found->id === $accountId);

        return KeyPermit::of($allowed->getOrThrow(IntegrationAccountRefused::unavailable()));
    }

    /**
     * The permit to read what GitHub gives about no repository, such as whose login it is.
     *
     * @param  ContainerCaller  $caller
     * @param  string  $accountId
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when a chat of the turn opens nothing to the account
     */
    public function permitForNoRepository(ContainerCaller $caller, string $accountId): KeyPermit
    {
        $allowed = array_find(
            $this->chatAccounts->accountsWithLentOf($caller),
            static fn (IntegrationAccount $found): bool => $found->id === $accountId,
        );

        $account = $allowed ?? throw IntegrationAccountRefused::unavailable();

        return KeyPermit::of($account);
    }

    /**
     * The permit to use an action that was just offered to the agent for the turn it is in.
     *
     * @param  OfferedAction  $offer
     * @return KeyPermit
     *
     * @throws ActionRefused when the account is gone
     */
    public function permitToCall(OfferedAction $offer): KeyPermit
    {
        return self::permitOf($offer);
    }

    /**
     * The permit to send the change its user allowed.
     *
     * @param  IntegrationChange  $change
     * @return KeyPermit
     *
     * @throws ActionRefused when the agent may no longer use its action
     */
    public function permitToSend(IntegrationChange $change): KeyPermit
    {
        $offer = $this->offers->getForChange($change);
        $account = self::accountOf($offer);

        try {
            if ($account->isOfGithub()) {
                $chats = $this->turns->chatsOfWork($change->actor_id, $change->inbox_id);

                $this->assertRepositoryOpen($change->actor_id, $chats, $account, $change->request);
            }
        } catch (IntegrationAccountRefused $refused) {
            throw ActionRefused::unavailable($refused);
        }

        return self::permitOf($offer);
    }

    /**
     * The permit for work of the agent that counts for the chats, with an account of its own or one of those chats.
     *
     * @param  Actor  $agent
     * @param  TurnChats  $chats
     * @param  IntegrationAccount  $account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when one of the chats does not allow the account
     */
    public function permitForWork(Actor $agent, TurnChats $chats, IntegrationAccount $account): KeyPermit
    {
        $isOwn = $account->isOwnedBy($agent) && $chats->limit->allows($account->id);

        if (! $isOwn && ! $this->ownerAccounts->includesIn($chats, $agent, $account)) {
            throw IntegrationAccountRefused::unavailable();
        }

        return KeyPermit::of($account);
    }

    /**
     * The permit to clone the repository for work of the agent that counts for the chats.
     *
     * @param  Actor  $agent
     * @param  TurnChats  $chats
     * @param  IntegrationAccount  $account
     * @param  string  $repository  its path on the server of the account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when one of the chats does not open the repository to the account
     */
    public function permitToClone(
        Actor $agent,
        TurnChats $chats,
        IntegrationAccount $account,
        string $repository,
    ): KeyPermit {
        $this->assertOpen($agent->actorId(), $chats, $account, $repository);

        return $this->permitForWork($agent, $chats, $account);
    }

    /**
     * The permit to see whether an account reaches a repository an agent was refused, before its user gets the request to
     * allow it. The agent gets nothing of what GitHub answers.
     */
    public function permitToLookUp(string $accountId): KeyPermit
    {
        $account = IntegrationAccount::query()->findOrFail($accountId);

        return KeyPermit::of($account);
    }

    /**
     * Refuses a request to GitHub for a repository that a chat of the agent's turn does not open; one to another service
     * names no repository.
     *
     * @param  string  $actorId
     * @param  OfferedAction  $offer
     * @param  PreparedRequestData  $request
     *
     * @throws IntegrationAccountRefused
     */
    public function assertReaches(string $actorId, OfferedAction $offer, PreparedRequestData $request): void
    {
        $account = self::accountOf($offer);

        if ($account->isOfGithub()) {
            $chats = $this->turns->chatsOf($actorId);

            $this->assertRepositoryOpen($actorId, $chats, $account, $request);
        }
    }

    /**
     * Refuses a request to GitHub for a repository that one of the chats does not open.
     *
     * @param  string  $agentId
     * @param  TurnChats  $chats
     * @param  IntegrationAccount  $account
     * @param  PreparedRequestData  $request
     * @return void
     */
    private function assertRepositoryOpen(
        string $agentId,
        TurnChats $chats,
        IntegrationAccount $account,
        PreparedRequestData $request,
    ): void {
        $repository = implode('/', array_slice(explode('/', $request->target), 2, 2));

        $this->assertOpen($agentId, $chats, $account, $repository);
    }

    /**
     * Refuses a repository on the server of the account that one of the chats does not open to it, and has its user asked
     * for it.
     */
    private function assertOpen(
        string $agentId,
        TurnChats $chats,
        IntegrationAccount $account,
        string $repository,
    ): void {
        if (! $chats->limit->allows($account->id)) {
            throw IntegrationAccountRefused::notOnList($account->displayName());
        }

        $inboxIds = $chats->allIds();

        $address = RepositoryAddress::on($account->repositoryHost(), $repository);
        $isOpen = $address->filter($this->onInChats->narrowedTo($chats->limit)->opensIn($inboxIds, $account, ?))->isDefined();

        if (! $isOpen) {
            $name = $address->map(static fn (RepositoryAddress $found): string => $found->displayName())
                ->getOrElse($repository);

            $this->jobs->dispatch(new RequestRefusedRepository($agentId, $inboxIds, $name));

            throw IntegrationAccountRefused::notListed($name);
        }
    }

    /**
     * The permit for the account the offered action signs in with.
     *
     * @param  OfferedAction  $offer
     * @return KeyPermit
     *
     * @throws ActionRefused when the account is gone
     */
    private static function permitOf(OfferedAction $offer): KeyPermit
    {
        $account = self::accountOf($offer);

        return KeyPermit::of($account);
    }

    /**
     * The account still connected for the offered action.
     */
    private static function accountOf(OfferedAction $offer): IntegrationAccount
    {
        return IntegrationAccount::findById($offer->accountId)->getOrThrow(ActionRefused::unavailable());
    }
}
