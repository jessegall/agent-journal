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
        $recorded = $run->hookCalls()->whereKey($command->callIds())->pluck('id');
        $recordedIds = $recorded->map(strval(...))->values()->all();

        foreach ($command->observed as $observed) {
            if (! $observed->call->isAmong($recordedIds)) {
                $this->recordNew($run, $observed->call, $observed->response);
            }
        }

        $this->noteLooks($run, array_column($command->observed, 'call'));

        return count($command->observed);
    }
}
