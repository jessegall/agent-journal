<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Docking\DockableQuestion;
use PhpOption\Option;

/**
 * Puts a question an agent asked in the chat the agent works in, where it is drawn as a card to answer.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedQuestion implements DisplayOnly, Job
{
    /**
     * @param  string  $questionId
     * @param  Option<string>  $runSubject  the subject of the run the question was asked in; none outside a run
     */
    public function __construct(public string $questionId, public Option $runSubject) {}

    /**
     * Shows the question in the chat it was asked in; one asked outside a chat gets none.
     */
    public function handle(ChatApi $chat, InboxesApi $inboxes): void
    {
        $inboxId = $this->runSubject->flatMap(InboxSubject::inboxIdOf(...));

        foreach ($inboxId->filter($inboxes->exists(...)) as $inboxId) {
            $chat->showRecord($inboxId, new DockableQuestion($this->questionId));
        }
    }
}
