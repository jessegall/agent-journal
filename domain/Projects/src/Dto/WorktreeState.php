<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;

/**
 * What only the worktree of an agent holds, as Git says it.
 */
final class WorktreeState extends JournalDto
{
    /**
     * @param  list<string>  $files  the files that are in no commit
     * @param  list<string>  $commits  the commits that are merged nowhere, with their subjects
     */
    public function __construct(public readonly array $files, public readonly array $commits) {}
}
