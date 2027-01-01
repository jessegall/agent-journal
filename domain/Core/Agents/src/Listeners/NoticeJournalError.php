<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\SystemLog\Events\SystemLogFailureRecorded;
use Domain\Core\Agents\Events\JournalErrorNoticed;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Names the agents that are told of errors of the journal when one is recorded, so that no other agent is walked for it.
 */
final readonly class NoticeJournalError
{
    public function __construct(private Dispatcher $events) {}

    /**
     * Raises the error for the agents that are told of errors and are not switched off; none when there are none.
     */
    public function handle(SystemLogFailureRecorded $failure): void
    {
        $actorIds = Agent::query()->hearingJournalErrors()->pluck('actor_id')->values()->all();

        if ($actorIds !== []) {
            $this->events->dispatch(new JournalErrorNoticed($actorIds));
        }
    }
}
