<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Events\MessageRepeated;

/**
 * Takes the text an agent is writing off the open chat when a message there says it already.
 */
final readonly class WithdrawRepeatedText
{
    public function __construct(private DriverRunStore $runs, private RunTextLog $texts) {}

    /**
     * Withdraws what the writer's newest run in the inbox shows.
     */
    public function handle(MessageRepeated $repeated): void
    {
        $filters = DriverRunFilters::byActors($repeated->writerId)
            ->forSubjects(InboxSubject::of($repeated->inboxId));

        foreach ($this->runs->findFirst($filters) as $run) {
            $this->texts->withdraw($run->origin());
        }
    }
}
