<?php

declare(strict_types=1);

namespace App\Assignments\Exceptions;

use App\Actors\Contracts\Actor;
use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * An actor asked to read or change an auto-assignment it may not; the message names the asker, never the target.
 */
final class AutoAssignmentRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forRead(Actor $actor): self
    {
        return new self("The {$actor->actorType()} {$actor->actorId()} may not read this auto-assignment.");
    }

    public static function forWrite(Actor $actor): self
    {
        return new self("The {$actor->actorType()} {$actor->actorId()} may not change this auto-assignment.");
    }

    protected function status(): int
    {
        return 403;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Forbidden;
    }
}
