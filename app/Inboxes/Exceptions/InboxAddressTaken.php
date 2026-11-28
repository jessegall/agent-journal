<?php

declare(strict_types=1);

namespace App\Inboxes\Exceptions;

use App\Bus\Contracts\RetriedConflict;
use RuntimeException;

/**
 * A concurrent open recorded the same member set's address first; the attempt runs again and finds that inbox.
 */
final class InboxAddressTaken extends RuntimeException implements RetriedConflict
{
    public static function forKey(string $memberKey): self
    {
        return new self("Another open recorded the address {$memberKey} first; the open runs again.");
    }
}
