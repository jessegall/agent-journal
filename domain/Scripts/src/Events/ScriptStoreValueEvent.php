<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a value a script keeps between its runs.
 */
interface ScriptStoreValueEvent extends BusMessage
{
    /**
     * The id of the kept value the event is about.
     */
    public string $storeValueId { get; }
}
