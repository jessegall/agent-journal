<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;

/**
 * A yes a user gave ahead, with the record the plan that is written or grown with it is for.
 */
final class ApprovedAhead extends JournalDto
{
    public function __construct(
        public readonly string $approvalId,
        public readonly RecordReference $subject,
    ) {}
}
