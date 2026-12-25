<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryGrant;

/**
 * Reads what the agents of a chat may do with an account: what a user set for it there, and a fixed rule for an account
 * nobody set.
 */
final readonly class ChatAccountReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorUserReader $users,
        private ActorResolver $actors,
    ) {}

    /**
     * What the agents of the chat may do with the account. What its user chose there counts while they may write in it.
     */
    public function accessIn(string $chatId, IntegrationAccount $account): ChatAccountAccess
    {
        $set = $this->setIn($chatId, $account);

        if ($set->filter(static fn (ChatAccount $found): bool => $found->is_chosen)->isEmpty()) {
            return $this->accessNobodyChose($chatId, $account, $set);
        }

        if ($this->isWriter($chatId, $account)) {
            return $set->get()->access;
        }

        return ChatAccountAccess::Off;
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

        $user = $this->actors->actorOf($account->owner_actor_id);
        $alone = InboxFilters::forActor($user)->withNobodyBut($this->users->idsUnder($account->owner_actor_id));
        $found = $this->inboxes->findMany($alone);

        if (! $account->isOfGithub()) {
            $found = $found->concat($this->inboxes->findMany(InboxFilters::ownedBy([$account->owner_actor_id])));
        }

        $setIds = ChatAccount::query()->forAccount($account->id)->pluck('inbox_id');

        return $found->pluck('id')->unique()->diff($setIds)->values()->all();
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

        foreach ($grants as $grant) {
            if ($lines->push($grant->address())->contains($this->opensIn($chatIds, $grant->account, ?))) {
                $lent[$grant->account_id] = $grant->account;
            }
        }

        return array_values($lent);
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

        $least = array_find($account->chatAccesses(), in_array(
            ?,
            $found,
            true,
        ));

        return $least ?? ChatAccountAccess::Off;
    }

    /**
     * What an account is in a chat where nobody chose anything for it: one of GitHub is on where only its user and their
     * agents take part, any other in each chat of its owner. How far is what it was before its user changed it for new
     * chats, or else what it is in new chats.
     *
     * @param  string  $chatId
     * @param  IntegrationAccount  $account
     * @param  Option<ChatAccount>  $kept
     * @return ChatAccountAccess
     */
    private function accessNobodyChose(string $chatId, IntegrationAccount $account, Option $kept): ChatAccountAccess
    {
        if (! $this->isOnByItself($chatId, $account)) {
            return ChatAccountAccess::Off;
        }

        return $kept->map(static fn (ChatAccount $set): ChatAccountAccess => $set->access)
            ->getOrElse($account->new_chats);
    }

    /**
     * Whether an account can be on in the chat without a choice.
     */
    private function isOnByItself(string $chatId, IntegrationAccount $account): bool
    {
        if ($this->isAlone($chatId, $account)) {
            return true;
        }

        return ! $account->isOfGithub()
            && $this->inboxes->exists(InboxFilters::ownedBy([$account->owner_actor_id])->only($chatId));
    }

    /**
     * Whether only the owner of the account and the agents that work for them take part in the chat.
     */
    private function isAlone(string $chatId, IntegrationAccount $account): bool
    {
        $teamIds = $this->users->idsUnder($account->owner_actor_id);

        return $this->inboxes->exists(InboxFilters::all()->only($chatId)->withNobodyBut($teamIds));
    }

    /**
     * Whether the user of the account may write in the chat.
     */
    private function isWriter(string $chatId, IntegrationAccount $account): bool
    {
        $user = $this->actors->actorOf($account->owner_actor_id);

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
