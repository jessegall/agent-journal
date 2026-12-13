<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives an agent created on a project the folder it chose: the project folder or a separate copy, prepared as that agent.
 */
#[RequiresOptionalDomain(AgentsDomain::class)]
final readonly class CreateCheckoutOfNewAgent implements ShouldQueue
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * Creates the agent's checkout on its project; an agent without a project gets none.
     */
    public function handle(AgentCreated $event): void
    {
        foreach ($event->projectId as $projectId) {
            $data = CreateProjectCheckoutData::from(['mode' => $event->folderMode]);

            $this->current->actingAs($event->actorId, fn (): mixed => $this->commands->dispatch(new CreateProjectCheckoutCommand($projectId, $data)));
        }
    }
}
