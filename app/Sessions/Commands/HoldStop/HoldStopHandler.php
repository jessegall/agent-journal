<?php

declare(strict_types=1);

namespace App\Sessions\Commands\HoldStop;

use App\Bus\Contracts\CommandHandler;
use App\States\AgentStacks;
use App\States\StartPayloads\StopHoldStart;
use App\States\StateBuilder;
use App\States\StopHoldState;

final readonly class HoldStopHandler implements CommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(HoldStopCommand $command): void
    {
        $start = new StopHoldStart($command->target(), $command->holdId);
        $this->stacks->pushForSession($command->target(), $this->states->makeAs(StopHoldState::class, $start));
    }
}
