<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;
use Override;

/**
 * A guard that refuses everything in the inboxes it is given, and keeps what it was asked.
 */
final class RefusingGuard implements AgentMessageGuard
{
    public const string REASON = 'Use the desk inbox.';

    /**
     * What the guard was asked, one line for each question.
     *
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param  list<string>  $closedInboxIds  those it refuses; every question about a new inbox or a member is refused
     */
    public function __construct(private readonly array $closedInboxIds = []) {}

    #[Override]
    public function refusalOf(string $writerId, string $inboxId): Option
    {
        $this->asked[] = "write {$writerId} {$inboxId}";

        return in_array($inboxId, $this->closedInboxIds, true) ? new Some(self::REASON) : new None();
    }

    #[Override]
    public function refusalToOpen(string $writerId, array $memberIds): Option
    {
        $this->asked[] = "open {$writerId}";

        return new Some(self::REASON);
    }

    #[Override]
    public function refusalToAdd(string $writerId, string $inboxId, string $memberId): Option
    {
        $this->asked[] = "add {$writerId} {$inboxId} {$memberId}";

        return new Some(self::REASON);
    }
}
