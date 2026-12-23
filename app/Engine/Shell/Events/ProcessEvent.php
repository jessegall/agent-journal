<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\HeardInPlace;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Shell\Models\Process;

/**
 * Something that happened to a process.
 */
#[HeardInPlace]
#[PlacedIn(Process::class, 'processId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface ProcessEvent extends BusMessage
{
    /**
     * The process the event is about.
     */
    public string $processId { get; }

    /**
     * The actor whose process it is.
     */
    public string $actorId { get; }
}
