<?php

declare(strict_types=1);

namespace App\Deprecated\States\Listeners;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Sessions\Commands\CertifyPassedStops\CertifyPassedStopsCommand;
use App\Deprecated\States\Engine\Engine\EngineAccess;
use App\Deprecated\States\Events\EngineTicked;

/**
 * Certifies passed stops whose agent never stopped again, on every engine pass; the sweep is bounded.
 *
 * @deprecated
 */
final readonly class CertifyPassedStop implements Listener
{
    public function __construct(private CommandBus $commands, private EngineAccess $access) {}

    public function handle(EngineTicked $event): void
    {
        $this->access->withinCleanup(
            CertifyPassedStopsCommand::CLEANUP_SCOPE,
            fn () => $this->commands->run(new CertifyPassedStopsCommand()),
        );
    }
}
