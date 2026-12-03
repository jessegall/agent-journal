<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A refusal the fixture shelf loader gives, shown to the page like any refusal.
 */
final class ShelfRefused extends RuntimeException implements CommandRefusal
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
