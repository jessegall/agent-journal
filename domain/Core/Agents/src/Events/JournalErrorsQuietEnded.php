<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The time in which an agent hears nothing more of errors of the journal is over.
 */
final readonly class JournalErrorsQuietEnded implements BusMessage
{
    public function __construct(public string $actorId) {}
}
