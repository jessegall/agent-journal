<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A refusal the Notes fixture module's commands and middleware give, shown to the caller like any command refusal.
 */
final class NoteRefused extends RuntimeException implements CommandRefusal
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
