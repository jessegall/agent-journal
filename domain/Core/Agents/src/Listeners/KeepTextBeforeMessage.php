<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Events\MessageCreated;

/**
 * Has what an agent wrote until someone else's message came in stay in the chat, whatever the agent answers next: a reply
 * it sends with a tool may be about that message, and takes the place of nothing before it.
 */
final readonly class KeepTextBeforeMessage
{
    public function __construct(private DriverRunStore $runs, private RunTextLog $texts) {}

    /**
     * Has the texts so far of each agent at work in the inbox stay to be written, but not those of the writer itself.
     */
    public function handle(MessageCreated $created): void
    {
        if ($created->memberActorIds === [$created->writerId]) {
            return;
        }

        $filters = DriverRunFilters::bySubjects(InboxSubject::of($created->inboxId))->working();

        $others = $this->runs->findMany($filters)
            ->reject(static fn (DriverRunContract $run): bool => $run->actorId === $created->writerId);

        foreach ($others as $run) {
            $this->texts->noteTool($run->origin(), [], isWork: true);
        }
    }
}
