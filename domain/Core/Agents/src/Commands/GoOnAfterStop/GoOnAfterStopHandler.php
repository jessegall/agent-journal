<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\GoOnAfterStop;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\Data\GoOnAfterStopData;
use Domain\Core\Agents\Models\Agent;

#[Handles(GoOnAfterStopCommand::class)]
final readonly class GoOnAfterStopHandler extends CommandHandler
{
    public function __construct(private ProcessReader $processes) {}

    /**
     * Forgets that the agent stopped with another, and has each agent that stopped with it go on, once.
     */
    public function handle(GoOnAfterStopCommand $command): void
    {
        foreach (Agent::query()->forActorId($command->actorId)->option() as $agent) {
            $agent->forgetStop();
        }

        $waiting = Agent::query()->stoppedWith($command->actorId)->undismissed()->get();

        if ($waiting->isEmpty()) {
            return;
        }

        $running = $this->processes->runningInBackgroundOfAny($waiting->pluck('actor_id')->values()->all());
        $runningIds = array_map(static fn (ProcessResource $process): string => $process->id, $running);

        $data = GoOnAfterStopData::from(['runningProcessIds' => $runningIds]);

        foreach ($waiting as $agent) {
            $agent->goOnAfterStop($data);
        }
    }
}
