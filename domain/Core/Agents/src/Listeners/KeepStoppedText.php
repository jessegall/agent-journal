<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Support\ShownTextKeeper;

/**
 * Keeps what an agent wrote until its turn was stopped as its message, so a stop loses nothing the user could read. An
 * agent in a container still writes until its driver is gone, so its text is kept at the end of the run.
 */
final readonly class KeepStoppedText
{
    public function __construct(private ShownTextKeeper $texts, private DriverRunStore $runs) {}

    /**
     * Writes the text of the run that stands in no message yet, unless the run ends with its turn.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        $endsWithTurn = $this->runs->openRunOfActor($stop->actorId)
            ->filter(static fn (DriverRun $open): bool => $open->id === $stop->runId && $open->worksInAgentContainer())
            ->isDefined();

        if (! $endsWithTurn) {
            $this->texts->keep(new RunOrigin($stop->runId, $stop->actorId, $stop->subject));
        }
    }
}
