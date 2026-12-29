<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Dto\WorkAllowance;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * The connected accounts of described services that belong to the owners of the chats an agent works for, so it works
 * with what its user connected without a profile naming it.
 */
#[Scoped]
final readonly class ChatOwnerAccountReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private TurnChatReader $turns,
        private ChatAccountReader $chatAccounts,
    ) {}

    /**
     * The described services the actor may use in the turn it is in, other than its own, each with its account.
     *
     * @param  Actor  $actor
     * @return list<DescribedService>
     */
    public function usableNowBy(Actor $actor): array
    {
        return $this->usableBy($actor, $this->turns->chatsOf($actor->actorId()));
    }

    /**
     * The described services the actor may use in a turn that counts for the chats, other than its own, or the one of one
     * account alone.
     *
     * @param  Actor  $actor
     * @param  TurnChats  $chats
     * @param  Option<string>  $accountId
     * @return list<DescribedService>
     */
    public function usableBy(Actor $actor, TurnChats $chats, Option $accountId = new None()): array
    {
        $services = array_filter(
            $this->usedIn($chats, $accountId),
            static fn (DescribedService $service): bool => $service->account->owner_actor_id !== $actor->actorId(),
        );

        return array_values($services);
    }

    /**
     * The accounts the actor may read lists with now: for an agent those that are on in every chat of its turn and any of
     * its own, and for a user their own.
     *
     * @param  Actor  $actor
     * @return Collection<int, IntegrationAccount>
     */
    public function readableNowBy(Actor $actor): Collection
    {
        $ofActor = IntegrationAccount::query()->forOwners([$actor->actorId()])->loadingDescribedService()->get();
        $chats = $this->turns->chatsOf($actor->actorId());
        $shared = $this->accountsIn($chats)->loadingDescribedService()->get()->filter($this->isWholeIn($chats, ?));

        return $ofActor->concat($shared)->unique('id')->sortByDesc('number')->values()->toBase();
    }

    /**
     * The described services an agent can use in a turn that counts for the chats, or the one of one account alone.
     *
     * @param  TurnChats  $chats
     * @param  Option<string>  $accountId
     * @return list<DescribedService>
     */
    public function usedIn(TurnChats $chats, Option $accountId = new None()): array
    {
        return $this->connectedIn($chats, $accountId)
            ->filter(fn (DescribedService $service): bool => $this->isOnIn($chats, $service->account))
            ->values()
            ->all();
    }

    /**
     * The actions offered by the chat owners' services, with the approval each account needs.
     *
     * @param  string  $actorId
     * @param  TurnChats  $chats
     * @param  list<WorkAllowance>  $allowances
     * @param  Option<string>  $accountId
     * @return list<OfferedAction>
     */
    public function actionsFor(
        string $actorId,
        TurnChats $chats,
        array $allowances,
        Option $accountId = new None(),
    ): array {
        $offers = [];

        foreach ($this->connectedIn($chats, $accountId) as $service) {
            $account = $service->account;

            if ($account->owner_actor_id === $actorId) {
                continue;
            }

            $access = $this->leastIn($chats, $account);

            if ($access->is(ChatAccountAccess::Off)) {
                continue;
            }

            $atOnce = $chats->offeringIds !== [] && $access->is(ChatAccountAccess::AtOnce);
            $allowed = $atOnce || array_any($allowances, $service->isCoveredBy(...));
            $offered = $allowed ? $service->offersAllowedOutright() : $service->offersWithApproval();

            array_push($offers, ...$offered);
        }

        return $offers;
    }

    /**
     * The connected services the offering chats can select, each loaded with its account.
     *
     * @param  TurnChats  $chats
     * @param  Option<string>  $accountId
     * @return Collection<int, DescribedService>
     */
    private function connectedIn(TurnChats $chats, Option $accountId = new None()): Collection
    {
        $accounts = $this->accountsIn($chats)->withStatus(IntegrationAccountStatus::Connected);

        foreach ($accountId as $only) {
            $accounts->whereKey($only);
        }

        return DescribedService::query()
            ->forAccounts($accounts)
            ->with('account')
            ->byName()
            ->get();
    }

    /**
     * Whether the account is of someone the actor works for now, and used in that chat.
     */
    public function includes(Actor $actor, IntegrationAccount $account): bool
    {
        return $this->includesIn($this->turns->chatsOf($actor->actorId()), $actor, $account);
    }

    /**
     * Whether the account is of someone the actor works for in a turn that counts for the chats, and used there.
     */
    public function includesIn(TurnChats $chats, Actor $actor, IntegrationAccount $account): bool
    {
        return $account->owner_actor_id !== $actor->actorId()
            && $this->accountsIn($chats)->whereKey($account->id)->exists()
            && $this->isOnIn($chats, $account);
    }

    /**
     * The accounts of the users the offering chats are for, and those somebody else in such a chat turned on there.
     *
     * @param  TurnChats  $chats
     * @return ModelQuery<IntegrationAccount>
     */
    private function accountsIn(TurnChats $chats): ModelQuery
    {
        $ownerIds = $this->inboxes->findMany(InboxFilters::all()->only($chats->offeringIds))
            ->flatMap(static fn (InboxContract $chat): array => iterator_to_array($chat->ownerActorId))
            ->unique()
            ->values()
            ->all();

        $chosenIds = ChatAccount::query()->forChats($chats->offeringIds)->turnedOn()->pluck('account_id')->map(strval(...))->values()->all();

        return IntegrationAccount::query()->forOwnersOrIds($ownerIds, $chosenIds);
    }

    /**
     * Whether the account is on in every chat of the turn, and in none for the repositories of a list alone, as what a
     * service lists goes over all of them.
     */
    private function isWholeIn(TurnChats $chats, IntegrationAccount $account): bool
    {
        return $this->leastIn($chats, $account)->isNotOneOf(ChatAccountAccess::Off, ChatAccountAccess::Chosen);
    }

    /**
     * The least that one of the chats of the turn lets its agents do with the account.
     */
    private function leastIn(TurnChats $chats, IntegrationAccount $account): ChatAccountAccess
    {
        return $this->chatAccounts->leastIn([...$chats->offeringIds, ...$chats->limitingIds], $account);
    }

    /**
     * Whether the account is on in every chat of the turn.
     */
    private function isOnIn(TurnChats $chats, IntegrationAccount $account): bool
    {
        return $this->chatAccounts->isOnIn([...$chats->offeringIds, ...$chats->limitingIds], $account);
    }
}
