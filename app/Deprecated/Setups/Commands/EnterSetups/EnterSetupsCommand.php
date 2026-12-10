<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\EnterSetups;

use App\Deprecated\Setups\Data\SetupEntryData;
use App\Deprecated\Setups\SetupCommand;

/**
 * The owner opens the journal: every setup they have no run of yet is offered, and the runs still open, neither set
 * aside nor finished, are answered in the order the Setups list shows them, so the first one opens.
 *
 * @extends SetupCommand<SetupEntryData>
 *
 * @deprecated
 */
final readonly class EnterSetupsCommand extends SetupCommand
{
}
