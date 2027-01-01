<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;

/**
 * The record a brief is about, with its holder as it was when the brief was given.
 */
final class BriefOrigin extends JournalDto
{
    public function __construct(
        public readonly RecordReference $record,
        public readonly int $holderRevision,
    ) {}
}
