<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A segment's retained output cannot be replayed into a new assessment: nothing was run again.
 *
 * @deprecated
 */
final class ReplayRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function evidenceRun(string $segmentRunId): self
    {
        return new self("Segment {$segmentRunId} belongs to an evidence sample: it replays only as proof material.");
    }

    public static function notEnded(string $segmentRunId): self
    {
        return new self("Segment {$segmentRunId} has not ended, so its output is not whole yet.");
    }

    public static function noPair(string $operation): self
    {
        return new self("{$operation} has no approved proven reader to replay with.");
    }

    public static function contractChanged(string $segmentRunId): self
    {
        return new self("The contract of segment {$segmentRunId}'s operation changed since it ran; run it again instead.");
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
