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
        foreach ($command->observed as $observed) {
            $this->record($run, $observed->call, $observed->response);
        }

        return count($command->observed);
    }
}
