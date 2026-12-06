<?php

declare(strict_types=1);

namespace App\Shell;

use App\Bus\Contracts\CommandBus;
use App\Projects\CurrentProject;
use App\Projects\Dtos\ProjectSelection;
use App\Projects\Models\Project;
use App\Shell\Commands\InstallShippedReader\InstallShippedReaderCommand;
use App\Shell\Dtos\ToolVersionReader;
use App\Shell\Rules\ShippedReaderCatalogue;

/**
 * Installs the readers Core ships for the project's installed tools, one install per tool at the version its reader
 * was proven on; a tool at another version is left alone, and one install failing leaves the others in place.
 */
final readonly class ShippedReaderInstaller
{
    public function __construct(
        private ShippedReaderCatalogue $readers,
        private CommandBus $commands,
        private CurrentProject $projects,
    ) {}

    /**
     * The tools installed, by the shipped readers that matched them, approved into the project alone.
     *
     * @return list<string>
     */
    public function install(ToolVersionReader $installed, string $folder, Project $project): array
    {
        $selection = ProjectSelection::of($project->id);

        return $this->projects->within(
            $selection,
            fn () => $this->installMatching($installed, $folder),
        );
    }

    /**
     * @return list<string>
     */
    private function installMatching(ToolVersionReader $installed, string $folder): array
    {
        $done = [];

        foreach ($this->readers->all() as $reader) {
            if (! $installed->hasInstalled($reader->versionSource, $reader->version)) {
                continue;
            }

            if ($this->commands->run(new InstallShippedReaderCommand($reader, $folder))->get()) {
                $done[] = $reader->tool;
            }
        }

        return $done;
    }
}
