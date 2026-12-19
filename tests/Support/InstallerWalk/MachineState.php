<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * What a walked installer's machine holds at one moment: its folders for the journal, the calls Docker and sudo were
 * given, whether Docker is installed, the installer's temporary files and its saved place.
 */
final readonly class MachineState
{
    /**
     * @param  array<string, FolderStatus>  $folders
     * @param  list<string>  $dockerCalls
     * @param  bool  $hasDocker
     * @param  bool  $keepsSavedStep
     * @param  bool  $keepsUserFiles
     */
    public function __construct(
        public array $folders,
        public array $dockerCalls,
        public bool $hasDocker,
        public bool $keepsSavedStep,
        public bool $keepsUserFiles,
    ) {}

    /**
     * What the folder held at this moment.
     */
    public function folder(string $folder): FolderStatus
    {
        return $this->folders[$folder] ?? FolderStatus::Absent;
    }
}
