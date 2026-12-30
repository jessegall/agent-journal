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
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\GiveProjectToChat\GiveProjectToChatCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Models\Project;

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
     * Gives the project to the chat, unless its user kept the repository closed, and creates the checkout of the new agent
     * on it, or lets it work in the folder on the user's machine. A refused checkout becomes the first message of the agent,
     * so the chat itself is kept.
     */
    public function handle(ChatStartedInProject $event): void
    {
        if ($event->isRepositoryOpened) {
            $this->commands->dispatch(new GiveProjectToChatCommand($event->project, $event->inboxId));
        }

        if (! $event->hasSeparatePreparation) {
            $this->current->actingAs($event->agentActorId, fn (): bool => $this->createCheckout($event));
        }
    }

    /**
     * Creates the checkout, or writes in the chat why it was refused; whether the checkout was made.
     */
    private function createCheckout(ChatStartedInProject $event): bool
    {
        try {
            $this->giveFolder($event);
        } catch (DomainRefusal $refusal) {
            $this->inboxes->send(
                $event->inboxId,
                $refusal->getMessage(),
                guarding: new Some(MessageGuarding::JournalWords),
            );

            return false;
        }

        return true;
    }

    /**
     * Lets the agent work in the folder on the user's machine where agents may, or creates its checkout of the project.
     */
    private function giveFolder(ChatStartedInProject $event): void
    {
        $wantsWorktree = $event->workspace->select(WorkspaceMode::Worktree)->isDefined();

        if (! $wantsWorktree && Project::query()->allowingFolderAgents()->whereKey($event->project)->exists()) {
            $this->commands->dispatch(new AddProjectFolderAgentCommand($event->project));

            return;
        }

        $mode = $this->folderMode($wantsWorktree, $event);
        $data = CreateProjectCheckoutData::fromFolderMode($mode);
        $inboxId = new Some($event->inboxId);

        $this->commands->dispatch(new CreateProjectCheckoutCommand($event->project, $data, $inboxId));
    }

    /**
     * The kind of folder the agent gets.
     */
    private function folderMode(bool $wantsWorktree, ChatStartedInProject $event): FolderMode
    {
        if ($wantsWorktree) {
            return FolderMode::Worktree;
        }

        return $event->folder->flatMap(FolderMode::findChosen(...))->getOrElse(FolderMode::ProjectFolder);
    }
}
