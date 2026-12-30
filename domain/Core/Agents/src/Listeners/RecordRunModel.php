<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunModelReported;
use Domain\Core\Agents\Commands\RecordAgentModel\RecordAgentModelCommand;

/**
 * Has an agent keep the model its run was reported to work on.
 */
final readonly class RecordRunModel
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the model of the run on its agent.
     */
    public function handle(DriverRunModelReported $reported): void
    {
        $this->commands->dispatch(new RecordAgentModelCommand($reported->actorId, $reported->model));
    }
}
