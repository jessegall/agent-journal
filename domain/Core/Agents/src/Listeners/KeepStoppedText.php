<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Jobs\WriteStoppedText;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Keeps what an agent in a terminal wrote until its turn was stopped as its message, so a stop loses nothing the user could
 * read. The terminal still shows lines for a moment, so it is written a little later, as one text. An agent in a
 * container writes until its driver is gone, so its text is kept at the end of the run, at the moment of the stop.
 */
final readonly class KeepStoppedText
{
    public function __construct(
        private ShownTextKeeper $texts,
        private DriverRunStore $runs,
        private Dispatcher $jobs,
    ) {}

    /**
     * Has the text of the run that stands in no message yet written in a moment, above the line that says it was stopped,
     * unless the run ends with its turn.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        $filters = DriverRunFilters::byActors($stop->actorId)->open()->withMachineRun();

        $endsWithTurn = $this->runs->findFirst($filters)
            ->filter(
                static fn (DriverRunContract $open): bool => $open->id === $stop->runId
                    && $open->worksInAgentContainer(),
            )
            ->isDefined();

        $origin = new RunOrigin($stop->runId, $stop->actorId, $stop->subject);
        $stoppedAt = CarbonImmutable::now();

        if ($endsWithTurn) {
            $this->texts->noteStop($origin, $stoppedAt);

            return;
        }

        $this->texts->hold($origin, $stoppedAt);

        $this->jobs->dispatch(new WriteStoppedText($stop->runId, $stoppedAt));
    }
}
