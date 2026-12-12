<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Drivers\HookCall;
use App\Engine\States\Behaviour;
use App\Engine\States\StateResponse;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Enums\HookType;

/**
 * A test behaviour: the program may not stop while its state is on the stack.
 */
final class DeniesStop extends Behaviour
{
    public function __construct(private readonly string $reason) {}

    /**
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        yield StateResponse::deny($this->reason);
    }
}
