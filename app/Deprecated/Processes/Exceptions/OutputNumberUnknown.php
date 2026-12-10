<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * No output of this number is readable by the caller: it does not exist, or its run is another actor's.
 *
 * @deprecated
 */
final class OutputNumberUnknown extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function number(int $number): self
    {
        return new self("No output numbered {$number} is yours to read.");
    }

    protected function status(): int
    {
        return 404;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
