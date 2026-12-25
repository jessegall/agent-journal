<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\ActorUserReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Reads what the agents of a chat may do with an account: what a user set for it there, and a fixed rule for an account
 * nobody set.
 */
final readonly class ChatAccountReader
{
    public function __construct(private InboxesApi $inboxes, private ActorUserReader $users) {}

    /**
     * What the agents of the chat may do with the account.
     */
    public function accessIn(string $chatId, IntegrationAccount $account): ChatAccountAccess
    {
        return ChatAccount::query()->forChat($chatId)->forAccount($account->id)->option()
            ->map(static fn (ChatAccount $set): ChatAccountAccess => $set->access)
            ->getOrCall(fn (): ChatAccountAccess => $this->accessNobodySet($chatId, $account));
    }

    /**
     * Whether a user turned the account on in the chat.
     */
    public function isChosenIn(string $chatId, IntegrationAccount $account): bool
    {
        return ChatAccount::query()->forChat($chatId)->forAccount($account->id)->turnedOn()->exists();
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
     * Whether the agents of every one of the chats may use the account for the repository: it is on for every repository
     * there, or for those on the list of the chat and this is one of them.
     *
     * @param  list<string>  $chatIds
     * @param  IntegrationAccount  $account
     * @param  RepositoryAddress  $address
     * @return bool
     */
    public function opensIn(array $chatIds, IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return array_all($chatIds, fn (string $chatId): bool => $this->opens(
            $chatId,
            $this->accessIn($chatId, $account),
            $address,
        ));
    }

    /**
     * Whether one of the chats closes the repository to the account by what a user set there.
     *
     * @param  list<string>  $chatIds
     * @param  IntegrationAccount  $account
     * @param  RepositoryAddress  $address
     * @return bool
     */
    public function isClosedByChoice(array $chatIds, IntegrationAccount $account, RepositoryAddress $address): bool
    {
        $set = ChatAccount::query()->forAccount($account->id)->forChats($chatIds)->get();

        return $set->contains(
            fn (ChatAccount $choice): bool => ! $this->opens($choice->inbox_id, $choice->access, $address),
        );
    }

    /**
     * Whether the access opens the repository in the chat.
     */
    private function opens(string $chatId, ChatAccountAccess $access, RepositoryAddress $address): bool
    {
        return match ($access) {
            ChatAccountAccess::All => true,
            ChatAccountAccess::Chosen => ChatRepository::query()->forChat($chatId)->covering($address)->exists(),
            default => false,
        };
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
        $least = array_find($account->chatAccesses(), static fn (ChatAccountAccess $access): bool => in_array(
            $access,
            $found,
            true,
        ));

        return $least ?? ChatAccountAccess::Off;
    }

    /**
     * What an account nobody set in the chat is there. One of GitHub is on where nobody but its user and their own agents
     * takes part, unless another one is on there by a choice. Any other is in the chats of its owner what the account says
     * for them.
     */
    private function accessNobodySet(string $chatId, IntegrationAccount $account): ChatAccountAccess
    {
        if ($account->provider === IntegrationManifestData::GITHUB) {
            if ($this->hasChosenGithub($chatId) || ! $this->isAlone($chatId, $account)) {
                return ChatAccountAccess::Off;
            }

            return $account->new_chats;
        }

        $filters = InboxFilters::ownedBy([$account->owner_actor_id])->only($chatId);

        if ($this->inboxes->exists($filters) || $this->isAlone($chatId, $account)) {
            return $account->new_chats;
        }

        return ChatAccountAccess::Off;
    }

    /**
     * Whether only the owner of the account and the agents that work for them take part in the chat.
     */
    private function isAlone(string $chatId, IntegrationAccount $account): bool
    {
        $ownIds = $this->users->idsUnder($account->owner_actor_id);

        return $this->inboxes->exists(InboxFilters::all()->only($chatId)->withNobodyBut($ownIds));
    }

    /**
     * Whether a user turned an account of GitHub on in the chat.
     */
    private function hasChosenGithub(string $chatId): bool
    {
        return ChatAccount::query()->forChat($chatId)->turnedOn()->forProvider(IntegrationManifestData::GITHUB)->exists();
    }
}
