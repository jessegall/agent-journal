<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A refusal the NumberedGroup fixture module gives when it refuses an entry.
 */
final class EntryRefused extends RuntimeException implements CommandRefusal
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
