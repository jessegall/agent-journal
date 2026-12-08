<?php

declare(strict_types=1);

namespace App\Projects\Commands\CreateProject;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\Models\Project;
use App\Projects\ProjectCommand;
use App\Support\Data\RecordIdentity;

/**
 * Finds the project of the key, or makes it of the key and label, its folder named after the label and kept free of
 * other projects' folder names: the installation's own project, a connected exported folder, a linked host folder.
 *
 * @extends ProjectCommand<RecordIdentity>
 */
#[HandledBy(CreateProjectHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'projects local-provision')]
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
