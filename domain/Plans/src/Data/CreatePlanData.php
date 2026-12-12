<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new plan is made with.
 */
final class CreatePlanData extends JournalData
{
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        public readonly string $brief,
    ) {}
}
