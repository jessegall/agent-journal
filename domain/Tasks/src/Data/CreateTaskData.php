<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new task is made with.
 */
final class CreateTaskData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Present]
        public readonly string $brief,
    ) {}
}
