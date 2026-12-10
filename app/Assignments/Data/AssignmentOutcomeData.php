<?php

declare(strict_types=1);

namespace App\Assignments\Data;

use App\Assignments\Enums\AssignmentOutcomeType;
use Spatie\LaravelData\Data;

/**
 * What one command did to one record: changed it, left it as it was, or skipped it because its work is over, with
 * the holder it has now.
 *
 * @deprecated
 */
final class AssignmentOutcomeData extends Data
{
    public function __construct(
        public readonly RecordHolder $record,
        public readonly AssignmentOutcomeType $type,
    ) {}
}
