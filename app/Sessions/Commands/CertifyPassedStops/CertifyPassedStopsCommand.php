<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyPassedStops;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Certifies the work of stops whose final checks passed after their stop was answered, so work is certified once even
 * when the agent never stops again; the engine runs it on each pass.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class CertifyPassedStopsCommand extends Command
{
    /**
     * The maintenance capability the engine grants for this sweep.
     */
    public const string CLEANUP_SCOPE = 'hooks.certify';
}
