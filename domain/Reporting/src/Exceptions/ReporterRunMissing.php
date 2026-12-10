<?php

declare(strict_types=1);

namespace Domain\Reporting\Exceptions;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * The caller runs no update report, so it has no window of changes to read.
 *
 * @deprecated
 */
final class ReporterRunMissing extends RuntimeException implements CommandRefusal
{
    public static function forActor(ActorReference $actor): self
    {
        return new self("{$actor->text()} runs no update report: only the reporter reads its window of changes.");
    }
}
