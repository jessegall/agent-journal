<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\CompactionEnd;
use App\Engine\Sessions\Events\RunCompactionEnded;
use App\Engine\Sessions\Events\RunCompactionStarted;
use Domain\Chat\Support\CompactionLine;

/**
 * Shows in the chat of a run that its context is compacted, and how that ended.
 */
#[DisplayOnly]
final readonly class MarkRunCompaction
{
    public function __construct(private CompactionLine $line) {}

    /**
     * Draws the line at the start, and finishes or leaves it at the end.
     */
    public function handle(RunCompactionStarted|RunCompactionEnded $event): void
    {
        $origin = new RunOrigin($event->runId, $event->actorId, $event->subject);

        if ($event instanceof RunCompactionStarted) {
            $this->line->start($origin);

            return;
        }

        if ($event->end === CompactionEnd::Finished) {
            $this->line->finish($origin);

            return;
        }

        $this->line->leave($origin);
    }
}
