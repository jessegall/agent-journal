<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCalls;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\HookCallRecordHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(RecordHookCallsCommand::class)]
final readonly class RecordHookCallsHandler extends HookCallRecordHandler
{
    /**
     * Records the hook calls on the driver run; one that is recorded already stays as it is.
     */
    public function handle(RecordHookCallsCommand $command, DriverRun $run): int
    {
        $recordedIds = $run->recordedCallIds($command->callIds());

        // In their order: a refusal is written before the stop that would give its call other words.
        foreach ($command->observedBeside($recordedIds) as $entry) {
            if ($entry instanceof ToolRefusalData) {
                $run->recordToolRefusal($entry);

                continue;
            }

            $this->recordNew($run, $entry->call, $entry->response);
        }

        $this->noteLooks($run, $command->calls());

        return count($command->observedCalls());
    }
}
