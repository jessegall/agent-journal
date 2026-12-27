<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Questions\Models\Question;

/**
 * Puts a question an agent raised in the chat its user answers it in, where it is drawn as a card to answer.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedQuestion implements Job
{
    public function __construct(public string $questionId, public RunOrigin $origin) {}

    /**
     * Shows the question once: in the chat of the user a child agent's work began in, or else in the chat of the run it
     * was raised in; one raised in a run of anything else gets none.
     */
    public function handle(ChatApi $chat, InboxesApi $inboxes): void
    {
        $inboxId = Question::findById($this->questionId)
            ->flatMap(static fn (Question $question): Option => $question->shown_inbox_id)
            ->orElse(InboxSubject::inboxIdOf($this->origin->subject));

        foreach ($inboxId->flatMap($inboxes->findById(...)) as $inbox) {
            $record = RecordReference::to(Question::class, $this->questionId);

            $chat->dockRecord($inbox->id, $record);
        }
    }
}
