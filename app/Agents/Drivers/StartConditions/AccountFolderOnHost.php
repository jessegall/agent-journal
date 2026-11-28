<?php

declare(strict_types=1);

namespace App\Agents\Drivers\StartConditions;

use App\Processes\Contracts\Condition;
use App\Values\DriverStart;

/**
 * A start whose account folder its host holds: the account folder of an owner's own terminal, or a saved account's
 * folder on the host. A contained start reads its account inside its container.
 *
 * @implements Condition<DriverStart>
 */
final readonly class AccountFolderOnHost implements Condition
{
    /**
     * @param  DriverStart  $start
     */
    public function holdsFor(object $start): bool
    {
        return new OwnTerminalStart()->holdsFor($start)
            || ($start->account?->folder !== null && ! new ContainedStart()->holdsFor($start));
    }
}
