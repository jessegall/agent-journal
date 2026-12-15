<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\DockableQuestion;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\QuestionsDomain;

/**
 * Puts a question an agent asked in the chat the agent works in, where it is drawn as a card to answer.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class MarkCreatedQuestion
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Creates the question's mark and card in the chat it was asked in; one asked outside a chat gets none.
     */
    public function handle(QuestionCreated $created): void
    {
        $inboxId = $created->runSubject->flatMap(InboxSubject::inboxIdOf(...));

        foreach ($inboxId->filter($this->inboxes->exists(...)) as $inboxId) {
            $dockable = new DockableQuestion($created->questionId);

            $this->commands->dispatch(new ShowRecordCommand($inboxId, $dockable));
        }
    }
}
