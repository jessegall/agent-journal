<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordHostCallFailure;

use App\Bus\Contracts\CommandHandler;
use App\Models\Projects\Host;
use Carbon\CarbonImmutable;

final readonly class RecordHostCallFailureHandler implements CommandHandler
{
    public function handle(RecordHostCallFailureCommand $command): void
    {
        $host = Host::query()->lockForUpdate()->findOrFail($command->hostId);

        $host->recordCallFailure(
            $command->route,
            $command->status,
            $command->reason,
            CarbonImmutable::now(),
        );
    }
}
