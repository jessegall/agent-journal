<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The GitHub accounts Git may reach a repository with for an agent, in the order they are tried.
 */
final class GitAccountChoice extends JournalDto
{
    /**
     * @param  list<IntegrationAccount>  $accounts
     * @param  Option<IntegrationAccountRefused>  $refusal  why an account close by may not be used
     * @param  list<string>  $closedInboxIds  the chats that do not open the repository, though an account is on there
     * @param  Option<IntegrationAccount>  $ofProject  the account the project was connected with, the only one that is tried
     */
    public function __construct(
        public readonly array $accounts,
        public readonly Option $refusal = new None(),
        public readonly array $closedInboxIds = [],
        public readonly Option $ofProject = new None(),
    ) {}

    /**
     * No account, and why; the chats are those whose users can allow it.
     *
     * @param  IntegrationAccountRefused  $refusal
     * @param  list<string>  $closedInboxIds
     * @return self
     */
    public static function refused(IntegrationAccountRefused $refusal, array $closedInboxIds = []): self
    {
        return new self([], new Some($refusal), $closedInboxIds);
    }

    /**
     * The account with the id, while it still is one of them.
     *
     * @param  string  $accountId
     * @return Option<IntegrationAccount>
     */
    public function find(string $accountId): Option
    {
        $found = array_find(
            $this->accounts,
            static fn (IntegrationAccount $account): bool => $account->id === $accountId,
        );

        return Option::fromValue($found);
    }

    /**
     * Whether the account is one of them.
     */
    public function offers(string $accountId): bool
    {
        return $this->find($accountId)->isDefined();
    }
}
