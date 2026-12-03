<?php

declare(strict_types=1);

namespace App\Assignments\Dtos;

use App\Assignments\Enums\AssignmentOutcomeType;
use Spatie\LaravelData\Dto;

/**
 * What one command did to one record: changed it, left it as it was, or skipped it because its work is over, with
 * the holder it has now.
 */
final class AssignmentOutcomeData extends Dto
{
    public function __construct(
        public readonly RecordHolder $record,
        public readonly AssignmentOutcomeType $type,
    ) {}
}
