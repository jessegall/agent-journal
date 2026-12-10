<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use InvalidArgumentException;

/**
 * A share asked to last fewer minutes than one or more than thirty days.
 *
 * @deprecated
 */
final class ShareDurationInvalid extends InvalidArgumentException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function of(int $minutes, int $fewest, int $most): self
    {
        return new self("A share lasts {$fewest} to {$most} minutes; {$minutes} is outside that.");
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
