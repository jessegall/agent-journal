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
    #[Override]
    public function choicesFor(Actor $actor): array
    {
        $choices = [];

        foreach (Project::query()->get() as $project) {
            $choices[] = CreationOptionData::from(['value' => $project->id, 'label' => $project->name]);
        }

        return $choices;
    }
}
