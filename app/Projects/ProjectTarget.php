<?php

declare(strict_types=1);

namespace App\Projects;

use App\Bus\CommandTarget;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;

/**
 * A command that runs inside one project, or Global, and writes a record it owns: the bus checks the sender may write
 * there. A command of any domain implements it beside its own base command, and uses ReadsProjectTarget.
 */
interface ProjectTarget extends CommandTarget, ProjectEntity
{
    public const string MODEL = Project::class;

    /**
     * The project, or Global, the written record will belong to.
     */
    public function owner(): ProjectOwner;
}
