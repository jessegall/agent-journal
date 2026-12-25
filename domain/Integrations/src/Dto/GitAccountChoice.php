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
     * @param  Option<IntegrationAccount>  $ofProject  the account the agent's project was given for the repository
     * @param  Option<IntegrationAccountRefused>  $refusal  why an account close by may not be used
     */
    public function __construct(
        public readonly array $accounts,
        public readonly Option $ofProject = new None(),
        public readonly Option $refusal = new None(),
    ) {}

    /**
     * No account, and why.
     */
    public static function refused(IntegrationAccountRefused $refusal): self
    {
        return new self([], refusal: new Some($refusal));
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
}
