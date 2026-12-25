<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Policies\IntegrationAccountPolicy;

/**
 * Permits an agent to open a key that every chat its turn counts for allows, as they allow it at that moment.
 */
final readonly class ChatAccess
{
    public function __construct(
        private GitAccountReader $gitAccounts,
        private ChatGithubAccountReader $chatAccounts,
        private ChatOwnerAccounts $ownerAccounts,
        private OfferedActionReader $offers,
        private IntegrationAccountPolicy $policy,
    ) {}

    /**
     * The permit to read or push the repository with the account.
     *
     * @param  ContainerCaller  $caller
     * @param  string  $repository
     * @param  IntegrationAccount  $account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when the turn may not use the account for it
     */
    public function permitForRepository(
        ContainerCaller $caller,
        string $repository,
        IntegrationAccount $account,
    ): KeyPermit {
        $allowed = $this->gitAccounts->accountsFor($caller, $repository)->find($account->id);

        return KeyPermit::of($allowed->getOrThrow(IntegrationAccountRefused::unavailable()));
    }

    /**
     * The permit to call GitHub with the account of the chat.
     *
     * @param  ContainerCaller  $caller
     * @param  IntegrationAccount  $account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused when the turn may not use the account
     */
    public function permitForGithub(ContainerCaller $caller, IntegrationAccount $account): KeyPermit
    {
        $allowed = $this->chatAccounts->accountOf($caller)
            ->filter(static fn (IntegrationAccount $found): bool => $found->is($account));

        return KeyPermit::of($allowed->getOrThrow(IntegrationAccountRefused::unavailable()));
    }

    /**
     * The permit to use the action in the turn the agent is in.
     *
     * @param  string  $actorId
     * @param  OfferedAction  $offer
     * @return KeyPermit
     *
     * @throws ActionRefused when the agent may not use it
     */
    public function permitToCall(string $actorId, OfferedAction $offer): KeyPermit
    {
        return self::permitOf($this->offers->get($actorId, $offer->reference()));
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
        return self::permitOf($this->offers->getForChange($change));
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
        if (! $this->policy->view($agent, $account) && ! $this->ownerAccounts->includesIn($chats, $agent, $account)) {
            throw IntegrationAccountRefused::unavailable();
        }

        return KeyPermit::of($account);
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
        $account = IntegrationAccount::findById($offer->accountId)->getOrThrow(ActionRefused::unavailable());

        return KeyPermit::of($account);
    }
}
