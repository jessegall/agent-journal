<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A refusal the fixture record loader gives, shown to the page like any refusal.
 */
final class FixtureReadRefused extends RuntimeException implements CommandRefusal
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
