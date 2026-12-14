<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives an agent created on a project the folder it chose: the project folder or a separate copy, prepared as that agent.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CreateCheckoutOfNewAgent implements ShouldQueue
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * Creates the new agent's checkout on the project, in the folder chosen for it.
     */
    public function handle(ChatStartedInProject $event): void
    {
        $data = CreateProjectCheckoutData::from(['mode' => $event->folderMode]);
        $command = new CreateProjectCheckoutCommand($event->projectId, $data);

        $this->current->actingAs($event->agentActorId, fn (): mixed => $this->commands->dispatch($command));
    }
}
