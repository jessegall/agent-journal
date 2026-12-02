<?php

declare(strict_types=1);

namespace App\Processes\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A run cannot go on under a number: another actor runs it, it was admitted to wait in the foreground, or its
 * foreground wait has not passed yet.
 */
final class MoveRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function ofAnotherActor(string $runId): self
    {
        return new self("Run {$runId} is another actor's; only the actor who runs it moves it on.");
    }

    public static function foreground(string $runId): self
    {
        return new self("Run {$runId} was admitted to wait in the foreground until it ends.");
    }

    public static function beforeDeadline(string $runId, int $seconds): self
    {
        return new self("Run {$runId} has not run its {$seconds} seconds of foreground wait yet.");
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
