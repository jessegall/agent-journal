<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\CreateProject;

use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Finds the project of the key, or makes it of the key and label, its folder named after the label and kept free of
 * other projects' folder names: the installation's own project, a connected exported folder, a linked host folder.
 *
 * @extends ProjectCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class CreateProjectCommand extends ProjectCommand
{
    public function __construct(
        public string $key,
        public string $label,
    ) {}

    /**
     * The folder name the label asks for.
     */
    public function folderName(): string
    {
        return Project::resolveFolderName($this->label);
    }
}
