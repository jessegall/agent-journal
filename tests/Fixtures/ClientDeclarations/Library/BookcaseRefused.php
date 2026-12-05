<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A refusal the fixture bookcase loader gives, shown to the page like any refusal.
 */
final class BookcaseRefused extends RuntimeException implements CommandRefusal
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
