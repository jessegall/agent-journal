<?php

declare(strict_types=1);

namespace App\Processes\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A watched command was not started: the calling session runs in no container, or the shell admission refused its
 * line.
 */
final class StartProcessRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function noContainer(): self
    {
        return new self('Your session runs in no container, so start_process has nowhere to run the command.');
    }

    public static function refused(string $code, string $reason): self
    {
        return new self("The command was refused ({$code}): {$reason}");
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
