<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Scripts\Models\Script;

/**
 * Something happened to a script.
 */
#[PlacedIn(Script::class, 'scriptId')]
interface ScriptEvent extends BusMessage
{
    /**
     * The id of the script the event is about.
     */
    public string $scriptId { get; }
}
