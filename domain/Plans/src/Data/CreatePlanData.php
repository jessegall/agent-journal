<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new plan is made with.
 */
final class CreatePlanData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $brief  none for a plan made without one
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        public readonly Option $brief = new None(),
    ) {}
}
