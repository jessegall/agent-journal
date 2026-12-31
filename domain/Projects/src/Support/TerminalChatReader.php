<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Models\Project;

/**
 * Reads the chat a terminal ran in about a project since the project was made.
 */
final readonly class TerminalChatReader
{
    public function __construct(
        private LinkReader $links,
        private DriverRunStore $runs,
    ) {}

    /**
     * The inbox of that chat, also of an earlier chat the terminal continued; none before a terminal ran.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    public function inboxIdOf(Project $project): Option
    {
        $record = RecordReference::of($project->holdingProject());
        $since = CarbonImmutable::createFromTimestamp($project->created_at->getTimestamp());
        $inboxIds = $this->links->idsWithSubject($record, Inbox::class);
        $subjects = array_map(InboxSubject::of(...), $inboxIds);

        return $this->runs->findFirst(DriverRunFilters::bySubjects($subjects)->startedInTerminalSince($since))
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject));
    }
}
