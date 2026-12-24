<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;

/**
 * Stops what the agent of a review works on.
 */
final readonly class ReviewStopper
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * What stops the turn of the agent in the chat of the review; none while no turn runs there.
     *
     * @param  string  $inboxId
     * @return Option<StopDriverRunCommand>
     */
    public function stopOf(string $inboxId): Option
    {
        return $this->runs->workingRunOf(InboxSubject::of($inboxId))
            ->map(static fn (DriverRun $run): StopDriverRunCommand => new StopDriverRunCommand($run->id));
    }
}
