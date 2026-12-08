<?php

declare(strict_types=1);

namespace App\Projects\Commands\CreateProject;

use App\Bus\Attributes\HandledBy;
use App\Projects\Models\Project;
use App\Projects\ProjectCommand;
use App\Support\Data\RecordIdentity;

/**
 * Makes a project of the key and label, its folder named after the label and kept free of other projects' folder
 * names; only provisioning the local project, connecting an exported folder and linking a host machine folder run it.
 *
 * @extends ProjectCommand<RecordIdentity>
 */
#[HandledBy(CreateProjectHandler::class)]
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
        return Project::folderNameOf($this->label);
    }
}
