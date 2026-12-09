<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * @extends ProjectCommand<null>
 */
#[HandledBy(SettleWorktreeRemovalHandler::class)]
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
