<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Enums\RunPresentation;
use App\States\Contracts\Events\RecordedChange;
use App\States\Data\ChangeOrigin;

/**
 * A shown run changed how it stands in the conversation it started from: it shows as running, or it ended. Each change
 * counts the run's presentation revision up, and carries when the run first showed and where it came from.
 */
final readonly class RunPresentationChanged implements ProcessEvent, RecordedChange
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public int $revision,
        public RunPresentation $presentation,
        public string $firstShownAt,
        public ChangeOrigin $origin,
    ) {}
}
