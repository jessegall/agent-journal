<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts\Events;

use App\Deprecated\Bus\Command;
use App\Deprecated\States\Contracts\Events\RecordedChange;
use App\Deprecated\Bus\Contracts\Events\Listener;

/**
 * A listener marked Durable: it says which recorded changes it takes, and answers the commands that take one, which
 * the journal runs once the change is delivered.
 *
 * @deprecated
 */
interface DurableListener extends Listener
{
    /**
     * Whether the change is written for this listener at all, decided while its transaction is still open.
     */
    public function accepts(RecordedChange $event): bool;

    /**
     * The commands that take the delivered change, run in order as the journal itself.
     *
     * @return iterable<Command<mixed>>
     */
    public function handle(RecordedChange $event): iterable;
}
