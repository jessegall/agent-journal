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
use PhpOption\Some;

/**
 * Gives an agent created on a project the folder it chose: the project folder or a separate copy, prepared as that agent
 * and offered in the chat that was started.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CreateCheckoutOfNewAgent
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
        $inboxId = new Some($event->inboxId);
        $command = new CreateProjectCheckoutCommand($event->projectId, $data, $inboxId);

        $this->current->actingAs($event->agentActorId, fn (): mixed => $this->commands->dispatch($command));
    }
}
