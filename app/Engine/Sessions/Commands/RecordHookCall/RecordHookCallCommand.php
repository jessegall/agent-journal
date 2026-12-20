<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;

/**
 * Records one hook call of a run.
 *
 * @extends Command<DriverRunHookCallResource>
 */
#[InternalCommand]
final readonly class RecordHookCallCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public HookCall $call,
        public HookResponse $response,
    ) {}
}
