<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use RuntimeException;

final class RoutineForkFailed extends RuntimeException
{
    public static function cannotRead(string $table): self
    {
        return new self("Cannot read {$table} in the routine fork.");
    }
}
