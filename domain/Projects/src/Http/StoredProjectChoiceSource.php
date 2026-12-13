<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\Contracts\ProjectChoiceSource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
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
        return StorageLock::query()->get()->pluck('project_id')->unique()->values()->all();
    }
}
