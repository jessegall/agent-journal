<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The key of an install step a build attempt finished.
 */
final class RecordAttemptStepData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly string $step,
    ) {}
}
