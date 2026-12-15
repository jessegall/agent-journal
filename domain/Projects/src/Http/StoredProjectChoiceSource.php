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

        foreach (Project::query()->withReadySource()->get() as $project) {
            $choices[] = CreationOptionData::from(['value' => $project->id, 'label' => $project->name]);
        }

        return $choices;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unusableFor(Actor $actor): array
    {
        $note = __('projects.choices.local_note');
        $unusable = [];

        foreach (Project::query()->linkedWithoutReadySource()->get() as $project) {
            $unusable[] = CreationOptionData::from([
                'value' => $project->id,
                'label' => $project->name,
                'note' => $note,
                'isUnavailable' => true,
            ]);
        }

        return $unusable;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connectOption(): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => 'connect',
            'label' => __('projects.choices.connect_label'),
            'href' => route('projects.add'),
        ]);
    }

    /**
     * The projects another agent writes in now, by the same folders a checkout checks: the project's ready copy, a folder
     * around or inside it, or the same folder by another path.
     *
     * {@inheritDoc}
     */
    #[Override]
    public function busyFor(Actor $actor): array
    {
        $busy = [];

        foreach (Project::query()->withReadySource()->get() as $project) {
            if ($this->isWrittenInByOthers($project, $actor)) {
                $busy[] = $project->id;
            }
        }

        return $busy;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(Actor $actor, string $projectId): bool
    {
        return Project::query()->withReadySource()->whereKey($projectId)->exists();
    }

    /**
     * Whether another actor holds a lock on the project's ready copy or a folder that overlaps it.
     */
    private function isWrittenInByOthers(Project $project, Actor $actor): bool
    {
        $source = $project->checkoutSource();

        return StorageLock::query()
            ->heldNear($source->location, $source->identity)
            ->heldByOthersThan($actor->getKey())
            ->exists();
    }
}
