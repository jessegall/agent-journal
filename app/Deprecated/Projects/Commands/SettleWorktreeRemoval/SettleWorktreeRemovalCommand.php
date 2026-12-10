<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\SettleWorktreeRemoval;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Projects\ProjectTarget;

/**
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class SettleWorktreeRemovalCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
        public string $treeId,
        public string $operationId,
        public bool $isRemoved,
        public string|null $diagnostic = null,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
