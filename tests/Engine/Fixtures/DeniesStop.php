<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Drivers\HookCall;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Behaviour;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Generator;

/**
 * A test behaviour: the program may not stop while its state is on the stack.
 */
final class DeniesStop extends Behaviour
{
    public function __construct(private readonly string $reason) {}

    /**
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield StateResponse::deny($this->reason);
    }
}
