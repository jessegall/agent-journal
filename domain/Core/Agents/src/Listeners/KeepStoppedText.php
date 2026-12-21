<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Core\Agents\Support\ShownTextKeeper;

/**
 * Keeps what an agent wrote until its turn was stopped as its message, so a stop loses nothing the user could read.
 */
final readonly class KeepStoppedText
{
    public function __construct(private ShownTextKeeper $texts) {}

    /**
     * Writes the text of the run that stands in no message yet.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        $this->texts->keep(new RunOrigin($stop->runId, $stop->actorId, $stop->subject));
    }
}
