<?php

declare(strict_types=1);

namespace App\Sessions\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A turn's prompt was handed in again with different words than the prompt it already accepted.
 */
final class TurnPromptRefused extends RuntimeException implements CommandRefusal
{
    public static function changedOnRepeat(string $turnId): self
    {
        return new self("Turn {$turnId} already accepted its prompt, and this one has different words. Nothing changed.");
    }
}
