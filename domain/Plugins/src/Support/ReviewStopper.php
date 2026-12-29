<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Container\Attributes\Scoped;

/**
 * Stops what the agent of a review works on.
 */
#[Scoped]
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
        $subject = InboxSubject::of($inboxId);

        return $this->runs->findFirst(DriverRunFilters::bySubjects($subject)->working())
            ->map(static fn (DriverRunContract $run): StopDriverRunCommand => new StopDriverRunCommand($run->id));
    }
}
