<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordHostCallAnswered;

use App\Bus\Contracts\CommandHandler;
use App\Models\Projects\Host;
use Carbon\CarbonImmutable;

final readonly class RecordHostCallAnsweredHandler implements CommandHandler
{
    public function handle(RecordHostCallAnsweredCommand $command): void
    {
        $host = Host::query()
            ->lockForUpdate()
            ->findOrFail($command->hostId);

        $host->recordCallAnswered($command->route, $command->reportedFailures, CarbonImmutable::now());
    }
}
