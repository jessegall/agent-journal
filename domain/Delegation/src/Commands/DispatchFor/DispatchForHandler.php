<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchFor;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchedAgentData;

#[Handles(DispatchForCommand::class)]
final readonly class DispatchForHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current, private CommandBus $commands) {}

    /**
     * Dispatches the work as its parent, with the parent's run history available.
     */
    public function handle(DispatchForCommand $command, Actor $parentActor): DispatchedAgentData
    {
        $dispatch = new DispatchAgentCommand($command->profileId, $command->data)->usingRunHistory();

        return $this->current->actingAs(
            $parentActor->actorId(),
            fn (): DispatchedAgentData => $this->commands->dispatch($dispatch),
        );
    }
}
