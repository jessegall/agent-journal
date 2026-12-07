<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyPassedStops;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sessions\SessionCommand;

/**
 * Certifies the work of stops whose final checks passed after their stop was answered, so work is certified once even
 * when the agent never stops again; the engine runs it on each pass.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(CertifyPassedStopsHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class CertifyPassedStopsCommand extends SessionCommand
{
    /**
     * The maintenance capability the engine grants for this sweep.
     */
    public const string CLEANUP_SCOPE = 'hooks.certify';
}
