<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordToolRefusal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(RecordToolRefusalCommand::class)]
final readonly class RecordToolRefusalHandler extends CommandHandler
{
    public function __construct(private HookEventLog $events) {}

    /**
     * Writes the refusal on the request of its call, or keeps it behind that call's hook when it is not recorded yet.
     */
    public function handle(DriverRun $run, ToolRefusalData $data): DriverRun
    {
        if ($run->lacksRequestOf($data)) {
            $this->events->addToolRefusal($run->id, $run->actor_id, $data);

            return $run;
        }

        $run->recordToolRefusal($data);

        return $run;
    }
}
