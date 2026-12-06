<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\RecordedChange;
use App\States\Data\ChangeOrigin;
use Domain\Chat\Contracts\ProcessCardEvent;
use Domain\Chat\Enums\RunPresentation;

/**
 * A shown run changed how it stands in the conversation it started from: it shows as running, or it ended. Each change
 * counts the run's presentation revision up, and carries when the run first showed, where it came from and the key of the run's project.
 */
final readonly class RunPresentationChanged implements ProcessCardEvent, RecordedChange
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public int $revision,
        public RunPresentation $presentation,
        public string $firstShownAt,
        public ChangeOrigin $origin,
        public string $projectKey,
    ) {}
}
