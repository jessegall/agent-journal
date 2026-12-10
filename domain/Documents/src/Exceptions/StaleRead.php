<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A continued read of a record that has a newer revision than the read began on.
 *
 * @deprecated
 */
final class StaleRead extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function revision(int $expectedRevision, int $currentRevision): self
    {
        return new self(
            "The record is at revision {$currentRevision} now, not {$expectedRevision}; read it again from the start.",
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
