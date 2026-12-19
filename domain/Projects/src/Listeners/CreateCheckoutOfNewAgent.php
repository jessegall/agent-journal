<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;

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
        private InboxesApi $inboxes,
    ) {}

    /**
     * Creates the new agent's checkout on the project, in the folder chosen for it; a refused checkout, such as a folder
     * another agent writes in, becomes the agent's first message in the new chat, so the chat itself is kept.
     */
    public function handle(ChatStartedInProject $event): void
    {
        $this->current->actingAs($event->agentActorId, fn (): bool => $this->createCheckout($event));
    }

    /**
     * Creates the checkout, or writes in the chat why it was refused; whether the checkout was made.
     */
    private function createCheckout(ChatStartedInProject $event): bool
    {
        $mode = $event->folder->flatMap(FolderMode::findChosen(...))->getOrElse(FolderMode::ProjectFolder);
        $data = CreateProjectCheckoutData::fromFolderMode($mode);
        $inboxId = new Some($event->inboxId);
        $command = new CreateProjectCheckoutCommand($event->project, $data, $inboxId);

        try {
            $this->commands->dispatch($command);
        } catch (DomainRefusal $refusal) {
            $this->inboxes->send($event->inboxId, $refusal->getMessage());

            return false;
        }

        return true;
    }
}
