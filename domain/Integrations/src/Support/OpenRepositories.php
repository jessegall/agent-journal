<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Git\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryGrant;
use Illuminate\Support\Collection;

/**
 * What one chat opens to some accounts: how far each is on there, what is on its list and what was given.
 */
final readonly class OpenRepositories
{
    /**
     * @param  array<string, ChatAccountAccess>  $accesses  by the id of the account
     * @param  list<string>  $turnedOffIds  the accounts a user turned off in the chat
     * @param  Collection<int, ChatRepository>  $lines  what is on the list of the chat
     * @param  Collection<int, RepositoryGrant>  $grants  what was given for the chat or for every chat
     */
    public function __construct(
        private array $accesses,
        private array $turnedOffIds,
        private Collection $lines,
        private Collection $grants,
    ) {}

    /**
     * Whether the chat opens the repository to the account.
     */
    public function includes(IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return match ($this->accesses[$account->id]) {
            ChatAccountAccess::All => true,
            ChatAccountAccess::Chosen => $this->isAddedByUser($account, $address) || $this->isGiven($account, $address),
            default => ! in_array($account->id, $this->turnedOffIds, true) && $this->isGiven($account, $address),
        };
    }

    /**
     * Whether the repository is on the list because the user of the account put it there.
     */
    private function isAddedByUser(IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return $this->lines->contains(
            static fn (ChatRepository $line): bool => $line->covers($address)
                && $line->actor_id === $account->owner_actor_id,
        );
    }

    /**
     * Whether the repository is on the list, and the user of the account gave it for the chat or for every chat.
     */
    private function isGiven(IntegrationAccount $account, RepositoryAddress $address): bool
    {
        return $this->grants->contains(self::isGrantFor(?, $account, $address))
            && $this->lines->contains(self::covers(?, $address));
    }

    /**
     * Whether the grant is of the account and covers the address.
     */
    private static function isGrantFor(
        RepositoryGrant $grant,
        IntegrationAccount $account,
        RepositoryAddress $address,
    ): bool {
        return $grant->account_id === $account->id && $grant->covers($address);
    }

    /**
     * Whether the line covers the address.
     */
    private static function covers(ChatRepository $line, RepositoryAddress $address): bool
    {
        return $line->covers($address);
    }
}
