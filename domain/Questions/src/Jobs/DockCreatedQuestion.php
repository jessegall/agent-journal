<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Questions\Models\Question;

/**
 * Puts a question an agent raised in the chat the agent works in, where it is drawn as a card to answer.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedQuestion implements DisplayOnly, Job
{
    public function __construct(public string $questionId, public RunOrigin $origin) {}

    /**
     * Shows the question in the chat of the run it was raised in; one raised in a run of anything else gets none.
     */
    public function handle(ChatApi $chat, InboxesApi $inboxes): void
    {
        $inboxId = InboxSubject::inboxIdOf($this->origin->subject);

        foreach ($inboxId->filter($inboxes->exists(...)) as $inboxId) {
            $chat->showRecord($inboxId, RecordReference::to(Question::class, $this->questionId));
        }
    }
}
