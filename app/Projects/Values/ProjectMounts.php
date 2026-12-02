<?php

declare(strict_types=1);

namespace App\Projects\Values;

use App\Agents\Enums\ProjectAccess;
use App\Docker\Values\Mount;

/**
 * The mounts an agent's container gets for a project it works in directly: the export the daemon holds, at the
 * project's folder under /projects, read-only or writable, with its .journal folder masked by an empty read-only one,
 * so the agent never sees the journal's own records of the folder.
 */
final readonly class ProjectMounts
{
    private const string JOURNAL_FOLDER = '.journal';

    public function __construct(
        public string $projectId,
        private ProjectExport $export,
        private string $containerFolder,
        public ProjectAccess $access,
    ) {}

    /**
     * Where the agent's commands start: the project's folder.
     */
    public function workingFolder(): string
    {
        return $this->containerFolder;
    }

    /**
     * @return list<Mount>
     */
    public function mounts(): array
    {
        return [
            new Mount($this->export->daemonPath, $this->workingFolder(), ! $this->access->permitsWrites()),
            Mount::mask($this->workingFolder().'/'.self::JOURNAL_FOLDER),
        ];
    }
}
