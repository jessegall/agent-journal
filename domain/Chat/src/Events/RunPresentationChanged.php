<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\States\Contracts\Events\RecordedChange;
use App\Deprecated\States\Data\ChangeOrigin;
use Domain\Chat\Contracts\ProcessCardEvent;
use Domain\Chat\Enums\RunPresentation;

/**
 * A shown run changed how it stands in the conversation it started from: it shows as running, or it ended. Each change
 * counts the run's presentation revision up, and carries when the run first showed and where it came from.
 *
 * @deprecated
 */
final readonly class RunPresentationChanged implements ProcessCardEvent, RecordedChange
{
    public function __construct(
        public string $runId,
        public int $revision,
        public RunPresentation $presentation,
        public string $firstShownAt,
        public ChangeOrigin $origin,
    ) {}
}
