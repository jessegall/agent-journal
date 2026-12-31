<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the journal got when it opened its own public address.
 */
enum TunnelReach: string
{
    use ComparesSelf;

    case Reached = 'reached';

    /**
     * The address answered, and not with the page of shared records the journal ships.
     */
    case PageUnreachable = 'page-unreachable';

    /**
     * The page opens, and what shows a shared record behind it does not answer.
     */
    case ViewerUnreachable = 'viewer-unreachable';

    /**
     * No answer at all came from here, which others may still get.
     */
    case Unverified = 'unverified';

    /**
     * Whether a visitor cannot open what is shared.
     */
    public function isFailure(): bool
    {
        return $this->isOneOf(self::PageUnreachable, self::ViewerUnreachable);
    }

    /**
     * What the user reads.
     */
    public function label(): string
    {
        return __("journal-links.reach.{$this->value}");
    }
}
