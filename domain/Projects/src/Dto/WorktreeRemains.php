<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\StorageContentsData;

/**
 * What only the worktree of an agent holds, with all that would be lost with it, read at one moment.
 */
final class WorktreeRemains extends JournalDto
{
    public function __construct(
        public readonly WorktreeState $state,
        public readonly StorageContentsData $contents,
    ) {}
}
