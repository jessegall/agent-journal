<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\Contracts\ProjectChoiceSource;
use Domain\Projects\Models\Project;
use Override;

/**
 * Every project, to choose from by its name.
 */
final readonly class StoredProjectChoiceSource implements ProjectChoiceSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choicesFor(Actor $actor): array
    {
        $choices = [];

        foreach (Project::query()->get() as $project) {
            $choices[] = CreationOptionData::from(['value' => $project->id, 'label' => $project->name]);
        }

        return $choices;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function busyFor(Actor $actor): array
    {
        $busy = Project::query()->get()->filter(self::isBusy(...))->pluck('id')->all();

        return array_values($busy);
    }

    /**
     * Whether an agent writes in the project's own folder now.
     */
    private static function isBusy(Project $project): bool
    {
        $folder = $project->firstReadySource();

        return $folder->isDefined() && $project->hasWritersIn($folder->get()->id);
    }
}
