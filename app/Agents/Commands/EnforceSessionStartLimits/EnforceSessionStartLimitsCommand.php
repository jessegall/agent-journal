<?php

declare(strict_types=1);

namespace App\Agents\Commands\EnforceSessionStartLimits;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * Stops every start past its wall limit and every session of a revoked profile revision; the engine runs it on each
 * pass.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::EngineCleanup)]
final readonly class EnforceSessionStartLimitsCommand extends Command
{
    /**
     * The maintenance capability the engine grants for this sweep.
     */
    public const string CLEANUP_SCOPE = 'agents.start-limits';
}
