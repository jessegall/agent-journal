<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReceiveHookCall;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Takes one hook call of a run: the states of its actor give their response, and the call is recorded on the run. A
 * call the hook script named is taken once: sent again, it gets the response it got.
 *
 * @extends Command<HookResponse>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReceiveHookCallCommand extends Command
{
    /**
     * @param  string  $runId
     * @param  HookCall  $call
     * @param  Option<HookRequest>  $request
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public HookCall $call,
        public Option $request = new None(),
    ) {}
}
