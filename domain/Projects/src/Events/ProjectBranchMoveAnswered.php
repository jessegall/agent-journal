<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use Domain\Projects\Enums\BranchMoveOutcome;

/**
 * A move of a branch of a project was tried.
 */
final readonly class ProjectBranchMoveAnswered implements ProjectEvent
{
    public function __construct(
        public string $projectId,
        public int $number,
        public string $moveId,
        public string $branch,
        public string $fromCommit,
        public string $toCommit,
        public BranchMoveOutcome $outcome,
    ) {}
}
