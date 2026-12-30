<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryGrant;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads what the agents of a chat may do with an account: what a user set for it there, and a fixed rule for an account
 * nobody set.
 */
#[Scoped]
#[ReadsWholeTable('grants are few: an account, a chat and a repository each', ['repository_grants'])]
final readonly class ChatAccountReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorUserReader $users,
        private ActorResolver $actors,
        private ActorOriginReader $origins,
    ) {}

    /**
     * What the agents of the chat may do with the account. What its user chose there counts while they may write in it.
     */
    public function accessIn(string $chatId, IntegrationAccount $account): ChatAccountAccess
    {
        return $this->accessesIn($chatId, new Collection([$account]))[$account->id];
    }

    /**
     * What the agents of the chat may do with each of the accounts, by the id of the account.
     *
     * @param  string  $chatId
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @return array<string, ChatAccountAccess>
     */
    public function accessesIn(string $chatId, Collection $accounts): array
    {
        if ($accounts->isEmpty()) {
            return [];
        }

        $accountIds = $accounts->map(static fn (IntegrationAccount $account): string => $account->id);
        $sets = ChatAccount::query()->forChat($chatId)->forAccounts($accountIds->values()->all())->get()->keyBy('account_id');
        $accesses = [];

        foreach ($accounts->groupBy('owner_actor_id') as $ownerId => $owned) {
            $accesses += $this->accessesOfOwner($chatId, $ownerId, $owned, $sets);
        }

        return $accesses;
    }

    /**
     * What the agents of the chat may do with each of the accounts of one user.
     *
     * @param  string  $chatId
     * @param  string  $ownerId
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @param  Collection<string, ChatAccount>  $sets  what is kept for the accounts in the chat
     * @return array<string, ChatAccountAccess>
     */
    private function accessesOfOwner(string $chatId, string $ownerId, Collection $accounts, Collection $sets): array
    {
        [$chosen, $others] = $accounts->partition(
            static fn (IntegrationAccount $account): bool => $sets->get($account->id)->is_chosen ?? false,
        );

        $isWriter = $chosen->isNotEmpty() && $this->isWriter($chatId, $ownerId);
        $accesses = [];

        foreach ($chosen as $account) {
            $accesses[$account->id] = $isWriter ? $sets[$account->id]->access : ChatAccountAccess::Off;
        }

        foreach ($this->onByThemselves($chatId, $ownerId, $others) as $account) {
            $kept = Option::fromArraysValue($sets, $account->id);

            $accesses[$account->id] = $kept->map(static fn (ChatAccount $set): ChatAccountAccess => $set->access)
                ->getOrElse($account->new_chats);
        }

        foreach ($others as $account) {
            $accesses[$account->id] ??= ChatAccountAccess::Off;
        }

        return $accesses;
    }

    /**
     * Those of the accounts of a user that are on in the chat without a choice: one of GitHub where only its user and
     * their agents take part, any other in each chat of the user that nobody of another journal is in.
     *
     * @param  string  $chatId
     * @param  string  $ownerId
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @return Collection<int, IntegrationAccount>
     */
    private function onByThemselves(string $chatId, string $ownerId, Collection $accounts): Collection
    {
        if ($accounts->isEmpty() || $this->isAlone($chatId, $ownerId)) {
            return $accounts;
        }

        $others = $accounts->reject(static fn (IntegrationAccount $account): bool => $account->keepsRepositories());

        if ($others->isEmpty()) {
            return $others;
        }

        $owned = $this->inboxes->findMany(InboxFilters::ownedBy([$ownerId])->only($chatId)->withMembers());

        return $this->idsWithoutOutsiders($owned) === [] ? new Collection() : $others;
    }

    /**
     * The chats where the account is on although nobody chose anything there, because of what it is in new chats.
     *
     * @param  IntegrationAccount  $account
     * @return list<string>
     */
    public function followingIds(IntegrationAccount $account): array
    {
        if ($account->new_chats->is(ChatAccountAccess::Off)) {
            return [];
        }

        $setIds = ChatAccount::query()->forAccount($account->id)->textsOf('inbox_id');
        $ids = array_diff($this->idsOnByThemselves($account), $setIds);

        return array_values($ids);
    }

    /**
     * What the account still is in the chats that kept it when its user changed it for new ones, by the id of each chat.
     *
     * @param  string  $accountId
     * @return Collection<string, ChatAccountAccess>
     */
    public function olderAccesses(string $accountId): Collection
    {
        $kept = ChatAccount::query()
            ->forAccount($accountId)
            ->unchosen()
            ->turnedOn()
            ->inPartsById()
            ->mapWithKeys(static fn (ChatAccount $set): array => [$set->inbox_id => $set->access])
            ->collect();

        if ($kept->isEmpty()) {
            return $kept;
        }

        $account = IntegrationAccount::query()->findOrFail($accountId);

        return $kept->only($this->idsOnByThemselves($account));
    }

    /**
     * The older chats that still open every repository to the account.
     *
     * @param  string  $accountId
     * @return list<string>
     */
    public function widerIds(string $accountId): array
    {
        return $this->olderAccesses($accountId)
            ->filter(static fn (ChatAccountAccess $access): bool => $access->is(ChatAccountAccess::All))
            ->keys()
            ->values()
            ->all();
    }

    /**
     * The chats where the account can be on without a choice.
     *
     * @param  IntegrationAccount  $account
     * @return list<string>
     */
    private function idsOnByThemselves(IntegrationAccount $account): array
    {
        $user = $this->actors->actorOf($account->owner_actor_id);
        $filters = InboxFilters::forActor($user)->withNobodyBut($this->users->idsUnder($account->owner_actor_id));
        $ids = $this->inboxes->findMany($filters, new Ids());

        if ($account->keepsRepositories()) {
            return $ids;
        }

        $ownedIds = $this->inboxes->findMany(InboxFilters::ownedBy([$account->owner_actor_id]), new Ids());

        foreach (array_chunk($ownedIds, QueryLimit::MOST_RECORDS) as $part) {
            $owned = $this->inboxes->findMany(InboxFilters::all()->only($part)->withMembers());

            $ids = [...$ids, ...$this->idsWithoutOutsiders($owned)];
        }

        return array_values(array_unique($ids));
    }

    /**
     * The ids of the chats.
     *
     * @param  Collection<string, covariant InboxContract>  $chats
     * @return list<string>
     */
    private static function idsOf(Collection $chats): array
    {
        return $chats->map(static fn (InboxContract $chat): string => $chat->id)->values()->all();
    }

    /**
     * Those of the chats that nobody of another journal takes part in.
     *
     * @param  Collection<string, covariant InboxContract>  $chats
     * @return list<string>
     */
    private function idsWithoutOutsiders(Collection $chats): array
    {
        $memberIds = $chats->flatMap(static fn (InboxContract $chat): array => $chat->memberActorIds());
        $outsiderIds = array_keys($this->origins->originsOf($memberIds->unique()->values()->all()));

        $inside = $chats->reject(
            static fn (InboxContract $chat): bool => array_intersect($chat->memberActorIds(), $outsiderIds) !== [],
        );

        return self::idsOf($inside);
    }

    /**
     * Whether the account is on in every one of the chats.
     *
     * @param  list<string>  $chatIds
     * @param  IntegrationAccount  $account
     * @return bool
     */
    public function isOnIn(array $chatIds, IntegrationAccount $account): bool
    {
        return array_all($chatIds, fn (string $chatId): bool => $this->accessIn($chatId, $account)->isNot(
            ChatAccountAccess::Off,
        ));
    }

    /**
     * Those of the accounts that are on in every one of the chats.
     *
     * @param  list<string>  $chatIds
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @return Collection<int, IntegrationAccount>
     */
    public function onAmong(array $chatIds, Collection $accounts): Collection
    {
        foreach ($chatIds as $chatId) {
            $accesses = $this->accessesIn($chatId, $accounts);

            $accounts = $accounts->filter(
                static fn (IntegrationAccount $account): bool => $accesses[$account->id]->isNot(ChatAccountAccess::Off),
            );
        }

        return $accounts->values();
    }

    /**
     * Those of the choices of the user that count: the user may write in the chat they were made in.
     *
     * @param  Collection<int, ChatAccount>  $choices
     * @param  string  $userId
     * @return Collection<int, ChatAccount>
     */
    public function countingAmong(Collection $choices, string $userId): Collection
    {
        $user = $this->actors->actorOf($userId);
        $chatIds = $choices->map(static fn (ChatAccount $choice): string => $choice->inbox_id)->values()->all();
        $writableIds = $this->inboxes->findMany(InboxFilters::writableBy($user)->only($chatIds), new Ids());

        return $choices->whereIn('inbox_id', $writableIds);
    }

    /**
     * Whether the agents of every one of the chats may use the account for the repository. It is on for every repository
     * there, or this one is on the list of the chat and its user put it there or gave it.
     *
     * @param  list<string>  $chatIds
     * @param  IntegrationAccount  $account
     * @param  RepositoryAddress  $address
     * @return bool
     */
    public function opensIn(array $chatIds, IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return array_all($chatIds, $this->opens(?, $account, $address));
    }

    /**
     * The accounts whose users gave them for something on the list of every one of the chats, each once.
     *
     * @param  non-empty-list<string>  $chatIds
     * @return list<IntegrationAccount>
     */
    public function lentIn(array $chatIds): array
    {
        $lines = ChatRepository::query()->listedIn($chatIds[0])->get()
            ->map(static fn (ChatRepository $line): RepositoryAddress => $line->address()
                ->getOrElse(RepositoryAddress::anyOf($line->host, $line->owner)));

        $lent = [];

        $grants = RepositoryGrant::query()->holdingIn($chatIds[0])->get()->load('account');

        foreach ($grants->groupBy('account_id') as $given) {
            $account = $given->firstOrFail()->account;
            $granted = $given->map(static fn (RepositoryGrant $grant): RepositoryAddress => $grant->address());
            $addresses = $lines->concat($granted);

            $isOpen = $this->opensIn($chatIds, $account, ?);

            if ($this->canOpenAny($chatIds, $account, $lines) && $addresses->contains($isOpen)) {
                $lent[] = $account;
            }
        }

        return $lent;
    }

    /**
     * Whether the chats can open anything to the account: with nothing on the list, only one that opens all there.
     *
     * @param  non-empty-list<string>  $chatIds
     * @param  IntegrationAccount  $account
     * @param  Collection<int, RepositoryAddress>  $lines
     * @return bool
     */
    private function canOpenAny(array $chatIds, IntegrationAccount $account, Collection $lines): bool
    {
        return $lines->isNotEmpty() || $this->leastIn($chatIds, $account)->is(ChatAccountAccess::All);
    }

    /**
     * Whether the chat opens the repository to the account.
     */
    private function opens(string $chatId, IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return match ($this->accessIn($chatId, $account)) {
            ChatAccountAccess::All => true,
            ChatAccountAccess::Chosen => $this->isAddedByUser($chatId, $account, $address)
                || $this->isGiven($chatId, $account, $address),
            default => ! $this->isTurnedOff($chatId, $account) && $this->isGiven($chatId, $account, $address),
        };
    }

    /**
     * Whether the repository is on the list of the chat because the user of the account put it there.
     */
    private function isAddedByUser(string $chatId, IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return ChatRepository::query()
            ->listedIn($chatId)
            ->addedBy($account->owner_actor_id)
            ->covering($address)
            ->exists();
    }

    /**
     * Whether the repository is on the list of the chat, and the user of the account gave it for that chat or for every
     * chat.
     */
    private function isGiven(string $chatId, IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return RepositoryGrant::query()->forAccount($account->id)->holdingIn($chatId)->covering($address)->exists()
            && ChatRepository::query()->listedIn($chatId)->covering($address)->exists();
    }

    /**
     * Whether a user turned the account off in the chat.
     */
    private function isTurnedOff(string $chatId, IntegrationAccount $account): bool
    {
        return $this->setIn($chatId, $account)->filter(
            static fn (ChatAccount $set): bool => $set->is_chosen && $set->access->is(ChatAccountAccess::Off),
        )->isDefined();
    }

    /**
     * The least that one of the chats lets its agents do with the account, and nothing without a chat.
     *
     * @param  list<string>  $chatIds
     * @param  IntegrationAccount  $account
     * @return ChatAccountAccess
     */
    public function leastIn(array $chatIds, IntegrationAccount $account): ChatAccountAccess
    {
        $found = array_map($this->accessIn(?, $account), $chatIds);

        $isFound = in_array(?, $found, true);

        return array_find($account->chatAccesses(), $isFound) ?? ChatAccountAccess::Off;
    }

    /**
     * Whether only the user and the agents that work for them take part in the chat.
     */
    private function isAlone(string $chatId, string $ownerId): bool
    {
        $teamIds = $this->users->idsUnder($ownerId);

        return $this->inboxes->exists(InboxFilters::all()->only($chatId)->withNobodyBut($teamIds));
    }

    /**
     * Whether the user may write in the chat.
     */
    private function isWriter(string $chatId, string $ownerId): bool
    {
        $user = $this->actors->actorOf($ownerId);

        return $this->inboxes->exists(InboxFilters::writableBy($user)->only($chatId));
    }

    /**
     * What is kept for the account in the chat.
     *
     * @param  string  $chatId
     * @param  IntegrationAccount  $account
     * @return Option<ChatAccount>
     */
    private function setIn(string $chatId, IntegrationAccount $account): Option
    {
        return ChatAccount::query()->forChat($chatId)->forAccount($account->id)->option();
    }
}
