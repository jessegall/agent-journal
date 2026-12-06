<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\CurrentProject;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Exceptions\ModelMissing;
use App\Projects\Exceptions\ProjectNotChosen;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The project a write of the journal's own records names: the selected one, or the journal's own project while every
 * project is selected.
 */
final readonly class SelectedProject
{
    public function __construct(
        private CurrentProject $projects,
        #[Resolver]
        private ProjectResolver $projectResolver,
    ) {}

    /**
     * @throws ProjectNotChosen when the selection is none
     * @throws ModelMissing when the selected project is gone
     */
    public function find(): Project
    {
        $selection = $this->projects->selection();

        if ($selection->type === ProjectSelectionType::All) {
            return $this->projectResolver->withKey(Project::localKey())->one()->resolve();
        }

        return $this->projectResolver->oneById($selection->projectId())->resolve();
    }
}
