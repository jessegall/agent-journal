<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new task is made with.
 */
final class CreateTaskData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $brief  none for a task made without one
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        public readonly Option $brief = new None(),
    ) {}
}
