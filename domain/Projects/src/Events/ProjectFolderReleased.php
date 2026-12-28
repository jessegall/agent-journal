<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * A writer gave back the project folders it held.
 */
final readonly class ProjectFolderReleased implements ProjectEvent, StartPreparationEvent
{
    public function __construct(public string $projectId, public int $number) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedStep(): StartStep
    {
        return StartStep::WaitForFolder;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedFor(): Option
    {
        return new None();
    }
}
