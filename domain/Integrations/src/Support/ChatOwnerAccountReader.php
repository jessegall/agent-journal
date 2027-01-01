<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\ActorUserReader;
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
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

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
        private ActorUserReader $users,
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
        return $this->readableIn($actor, $this->turns->chatsOf($actor->actorId()));
    }

    /**
     * The accounts the actor may read lists with in a turn that counts for the chats.
     *
     * @param  Actor  $actor
     * @param  TurnChats  $chats
     * @return Collection<int, IntegrationAccount>
     */
    private function readableIn(Actor $actor, TurnChats $chats): Collection
    {
        $ofActor = IntegrationAccount::query()->forOwners([$actor->actorId()])->loadingDescribedService()->get()
            ->filter(static fn (IntegrationAccount $account): bool => $chats->limit->allows($account->id));

        $accounts = $this->accountsIn($chats)->loadingDescribedService()->get();
        $accesses = $this->chatAccounts->leastAmong($chats->allIds(), $accounts);

        $shared = $accounts->filter(static function (IntegrationAccount $account) use ($chats, $accesses): bool {
            $access = $chats->limit->accessOf($account->id, $accesses[$account->id]);

            return $access->isNotOneOf(ChatAccountAccess::Off, ChatAccountAccess::Chosen);
        });

        return $ofActor->concat($shared)->unique('id')->sortByDesc('number')->values()->toBase();
    }

    /**
     * Why the actor cannot read the lists of each connected account of the service that its turn or itself has, by the
     * account's id.
     *
     * @param  Actor  $actor
     * @param  string  $provider
     * @return Collection<string, IntegrationAccountRefused>
     */
    public function closedNowTo(Actor $actor, string $provider): Collection
    {
        return $this->closedIn($actor, $this->turns->chatsOf($actor->actorId()), $provider);
    }

    /**
     * Why the actor finds no account of the service: what closes a connected one, or else that none is connected.
     */
    public function whyMissing(Actor $actor, string $provider, string $serviceName): IntegrationAccountRefused
    {
        $chats = $this->turns->chatsOf($actor->actorId());

        foreach ($this->closedIn($actor, $chats, $provider) as $reason) {
            return $reason;
        }

        if ($chats->offeringIds === [] && $this->isConnectedFor($actor, $provider)) {
            return IntegrationAccountRefused::noUserChat($serviceName);
        }

        return IntegrationAccountRefused::missing($serviceName);
    }

    /**
     * Why the actor may not use the account with this id, when a chat of its turn has it; none for any other account.
     *
     * @param  Actor  $actor
     * @param  string  $accountId
     * @return Option<IntegrationAccountRefused>
     */
    public function refusalOfUse(Actor $actor, string $accountId): Option
    {
        $chats = $this->turns->chatsOf($actor->actorId());

        foreach (IntegrationAccount::query()->whereKey($accountId)->get() as $account) {
            $reason = Option::fromValue($this->closedIn($actor, $chats, $account->provider)->get($account->id));

            if ($reason->isDefined() && ! $this->includesIn($chats, $actor, $account)) {
                return $reason;
            }
        }

        return new None();
    }

    /**
     * Why each connected account of the service is closed to reading lists in a turn that counts for the chats.
     *
     * @param  Actor  $actor
     * @param  TurnChats  $chats
     * @param  string  $provider
     * @return Collection<string, IntegrationAccountRefused>
     */
    private function closedIn(Actor $actor, TurnChats $chats, string $provider): Collection
    {
        $ofActor = IntegrationAccount::query()->forOwners([$actor->actorId()])->forProvider($provider)
            ->withStatus(IntegrationAccountStatus::Connected)->get();

        $shared = $this->accountsIn($chats)->forProvider($provider)
            ->withStatus(IntegrationAccountStatus::Connected)->get();

        $readableIds = $this->readableIn($actor, $chats)->pluck('id');

        $closed = $ofActor->concat($shared)->unique('id')->whereNotIn('id', $readableIds)->toBase();
        $allIds = $chats->allIds();
        $offered = $this->chatAccounts->leastAmong($chats->offeringIds, $closed);

        $throughout = $allIds === $chats->offeringIds
            ? $offered
            : $this->chatAccounts->leastAmong($allIds, $closed);

        return $closed->mapWithKeys(
            fn (IntegrationAccount $account): array => [
                $account->id => $this->whyClosed($chats, $account, $offered[$account->id], $throughout[$account->id]),
            ],
        );
    }

    /**
     * Why the lists of an account are closed in a turn that counts for the chats.
     */
    private function whyClosed(
        TurnChats $chats,
        IntegrationAccount $account,
        ChatAccountAccess $offered,
        ChatAccountAccess $throughout,
    ): IntegrationAccountRefused {
        if (! $chats->limit->allows($account->id)) {
            return IntegrationAccountRefused::notOnList($account->displayName());
        }

        if ($chats->offeringIds !== [] && $offered->is(ChatAccountAccess::Off)) {
            return IntegrationAccountRefused::notChosen($account->service_name);
        }

        if (($chats->allIds() !== [] && $throughout->is(ChatAccountAccess::Off))
            || $offered->isNotOneOf(ChatAccountAccess::Off, ChatAccountAccess::Chosen)) {
            return IntegrationAccountRefused::serviceHeldBack($account->service_name);
        }

        return IntegrationAccountRefused::chosenOnly($account->service_name);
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
        $connected = $this->connectedIn($chats, $accountId);
        $accounts = $connected->map(static fn (DescribedService $service): IntegrationAccount => $service->account);
        $on = $this->chatAccounts->onAmong($chats->allIds(), $accounts)->pluck('id')->all();

        return $connected->filter(static fn (DescribedService $service): bool => $chats->limit->allows($service->account_id)
            && in_array($service->account_id, $on, true))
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

            $atOnce = $chats->offeringIds !== [] && $access->is(ChatAccountAccess::AtOnce)
                && $this->leastIn($chats->forApproval(), $account)->is(ChatAccountAccess::AtOnce);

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
     * Whether the lists of the agent leave it the account, also one of its own.
     */
    public function isListedFor(Actor $actor, string $accountId): bool
    {
        return $this->turns->chatsOf($actor->actorId())->limit->allows($accountId);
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
     * Whether the user of the actor connected the service.
     */
    private function isConnectedFor(Actor $actor, string $provider): bool
    {
        return IntegrationAccount::query()->forOwners([$this->users->userOf($actor)])->forProvider($provider)
            ->withStatus(IntegrationAccountStatus::Connected)->exists();
    }

    /**
     * The least that one of the chats of the turn lets its agents do with the account.
     */
    private function leastIn(TurnChats $chats, IntegrationAccount $account): ChatAccountAccess
    {
        $ofChats = $this->chatAccounts->leastIn($chats->allIds(), $account);

        return $chats->limit->accessOf($account->id, $ofChats);
    }

    /**
     * Whether the account is on in every chat of the turn.
     */
    private function isOnIn(TurnChats $chats, IntegrationAccount $account): bool
    {
        return $chats->limit->allows($account->id) && $this->chatAccounts->isOnIn($chats->allIds(), $account);
    }
}
