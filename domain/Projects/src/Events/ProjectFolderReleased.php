<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * The turn of a writer in the folders of a project is over, so another actor may have one there.
 */
final readonly class ProjectFolderReleased implements ProjectEvent, StartPreparationEvent
{
    public function __construct(public string $projectId, public int $number) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedStep(): Option
    {
        return new Some(StartStep::WaitForFolder);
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
