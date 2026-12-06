<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetups;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Setups\Data\SetupEntryData;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner opens the journal: every setup they have no run of yet is offered, and the runs still open, neither set
 * aside nor finished, are answered in the order the Setups list shows them, so the first one opens.
 *
 * @extends SetupCommand<SetupEntryData>
 */
#[Authorize(SetupsPolicy::class, AccessType::Create)]
final readonly class EnterSetupsCommand extends SetupCommand {}
