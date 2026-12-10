<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;
use App\States\Data\StackTarget;

/**
 * The session admitted to work in a project: the project and the folder its commands run in, at the assignment
 * revision its start saw.
 *
 * @deprecated
 */
final readonly class ProjectStart implements StartPayload
{
    public function __construct(
        public StackTarget $target,
        public string $projectId,
        public string $folder,
        public int $assignmentRevision,
        public string|null $admissionId = null,
    ) {}
}
