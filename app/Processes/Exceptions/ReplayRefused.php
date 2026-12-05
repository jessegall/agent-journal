<?php

declare(strict_types=1);

namespace App\Processes\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A segment's retained output cannot be replayed into a new assessment: nothing was run again.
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

    public static function ofAnotherActor(string $segmentRunId): self
    {
        return new self("Only a user, or the actor who ran segment {$segmentRunId}, may replay it.");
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
