<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCalls;

use App\Engine\Bus\Attributes\Handles;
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

        foreach ($command->observedBeside($recordedIds) as $observed) {
            $this->recordNew($run, $observed->call, $observed->response);
        }

        $this->noteLooks($run, $command->calls());

        return count($command->observed);
    }
}
