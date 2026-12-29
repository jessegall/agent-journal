<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Sessions\HookCallRecordHandler;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;

#[Handles(RecordHookCallCommand::class)]
final readonly class RecordHookCallHandler extends HookCallRecordHandler
{
    /**
     * Records the hook call on the driver run and gives it back; one that is recorded already is given back as it is.
     */
    public function handle(RecordHookCallCommand $command, DriverRun $run): DriverRunHookCall
    {
        $recorded = $this->record($run, $command->call, $command->response);

        $this->noteLooks($run, [$command->call]);

        return $recorded;
    }
}
