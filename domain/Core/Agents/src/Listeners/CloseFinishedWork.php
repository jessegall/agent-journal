<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Options\Option;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\FinishedWorkCloser;

/**
 * Checks if an ended run was the last step of a child agent's work.
 */
final readonly class CloseFinishedWork
{
    public function __construct(private FinishedWorkCloser $work) {}

    /**
     * Closes the finished assignment of a child agent whose run ended.
     */
    public function handle(DriverRunEnded $event): void
    {
        $assignment = InboxSubject::inboxIdOf($event->subject)->flatMap(
            static fn (string $inboxId): Option => AgentAssignment::query()
                ->forInbox($inboxId)
                ->forChildActor($event->actorId)
                ->option(),
        );

        foreach ($assignment as $work) {
            $this->work->close($work);
        }
    }
}
