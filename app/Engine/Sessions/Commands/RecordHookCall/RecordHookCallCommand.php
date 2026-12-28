<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CompletingCommand;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;

/**
 * Records one hook call of a run, once: one that is recorded already stays as it is.
 *
 * @extends Command<DriverRunHookCallResource>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordHookCallCommand extends Command implements CompletingCommand
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public HookCall $call,
        public HookResponse $response,
    ) {}
}
