<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordToolRefusal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(RecordToolRefusalCommand::class)]
final readonly class RecordToolRefusalHandler extends CommandHandler
{
    /**
     * Writes the refusal on the run's newest request of the tool that has none yet.
     */
    public function handle(DriverRun $run, ToolRefusalData $data): DriverRun
    {
        $run->recordToolRefusal($data);

        return $run;
    }
}
