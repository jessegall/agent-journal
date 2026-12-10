<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\CertifyPassedStops;

use App\Deprecated\Sessions\SessionCommand;

/**
 * Certifies the work of stops whose final checks passed after their stop was answered, so work is certified once even
 * when the agent never stops again; the engine runs it on each pass.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class CertifyPassedStopsCommand extends SessionCommand
{
    /**
     * The maintenance capability the engine grants for this sweep.
     */
    public const string CLEANUP_SCOPE = 'hooks.certify';
}
