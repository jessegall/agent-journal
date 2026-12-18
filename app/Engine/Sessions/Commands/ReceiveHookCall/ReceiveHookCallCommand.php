<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReceiveHookCall;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Takes one hook call of a run: the states of its actor give their response, and the call is recorded on the run.
 *
 * @extends Command<HookResponse>
 */
#[Atomic]
final readonly class ReceiveHookCallCommand extends Command implements InternalCommand
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public HookCall $call,
    ) {}
}
