<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\CurrentProject;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Exceptions\ModelMissing;
use App\Projects\Exceptions\ProjectNotSelected;
use App\Projects\Models\Project;
use App\Resolvers\Projects\KeyedProjectResolver;
use App\Resolvers\Projects\ProjectResolver;

/**
 * The project a write of the journal's own records names: the selected one, or the journal's own project while every
 * project is selected.
 */
final readonly class SelectedProject
{
    public function __construct(

        // ----------[ Dependencies ]----------

        private CurrentProject $projects,

    ) {}

    /**
     * @throws ProjectNotSelected when the selection is none
     * @throws ModelMissing when the selected project is gone
     */
    public function find(): Project
    {
        $selection = $this->projects->selection();

        if ($selection->type === ProjectSelectionType::All) {
            return KeyedProjectResolver::of(Project::localKey())->resolve();
        }

        return ProjectResolver::one($selection->projectId())->resolve();
    }
}
