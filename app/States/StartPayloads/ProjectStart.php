<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\Agents\Enums\ProjectAccess;
use App\States\Contracts\StartPayload;
use App\States\Data\StackTarget;

/**
 * The session admitted to work in a project: the project, the folder its commands run in and the access it was frozen
 * with, at the assignment revision its start saw.
 */
final readonly class ProjectStart implements StartPayload
{
    public function __construct(
        public StackTarget $target,
        public string $projectId,
        public string $folder,
        public ProjectAccess $access,
        public int $assignmentRevision,
    ) {}
}
