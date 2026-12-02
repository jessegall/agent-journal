<?php

declare(strict_types=1);

namespace App\Engine\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Engine\EngineAccess;
use App\Engine\Events\EngineTicked;
use App\Sessions\Commands\CertifyPassedStops\CertifyPassedStopsCommand;

/**
 * Certifies passed stops whose agent never stopped again, on every engine pass; the sweep is bounded.
 */
final readonly class CertifyPassedStops implements Listener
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
