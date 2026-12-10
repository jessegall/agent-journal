<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A run that is not lost cannot be retried or have its leftover processes stopped.
 *
 * @deprecated
 */
final class RetryRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function notLost(string $runId): self
    {
        return new self("Run {$runId} is not lost; only a lost run is retried or has its leftover processes stopped.");
    }

    public static function otherLine(string $runId): self
    {
        return new self("The line is not the one run {$runId} ran; a retry admits the same line again.");
    }

    public static function refused(string $code, string $reason): self
    {
        return new self("The retry was refused by admission ({$code}): {$reason} Nothing in this request started.");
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
