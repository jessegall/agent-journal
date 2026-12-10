<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A reader is written only for a program its project classified.
 *
 * @deprecated
 */
final class ShellCommandUnclassified extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function program(string $program): self
    {
        return new self("{$program} is not classified in this project; classify it with shell_commands_classify first.");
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
