<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartInstallationInspection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Generator;

#[Handles(StartInstallationInspectionCommand::class)]
final readonly class StartInstallationInspectionHandler extends CommandHandler
{
    /**
     * Queues the check.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(): Generator
    {
        yield new InspectInstallationStorage();
    }
}
