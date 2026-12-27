<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordToolFailure;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(RecordToolFailureCommand::class)]
final readonly class RecordToolFailureHandler extends CommandHandler
{
    /**
     * Writes the failure on the request of the tool, unless it has a result already.
     */
    public function handle(RecordToolFailureCommand $command, DriverRun $run): DriverRun
    {
        $run->recordToolFailure($command->failure);

        return $run;
    }
}
