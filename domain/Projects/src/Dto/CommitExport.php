<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\CommitExportOutcome;

/**
 * What came of taking a commit's files out of a project.
 */
final class CommitExport extends JournalDto
{
    /**
     * @param  CommitExportOutcome  $outcome
     * @param  int  $bytes  the size of the files written
     * @param  Option<string>  $refusedPath
     */
    public function __construct(
        public readonly CommitExportOutcome $outcome,
        public readonly int $bytes = 0,
        public readonly Option $refusedPath = new None(),
    ) {}
}
