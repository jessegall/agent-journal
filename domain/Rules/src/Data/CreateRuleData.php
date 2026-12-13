<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new rule is made with.
 */
final class CreateRuleData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(2000)]
        public readonly string $text,
    ) {}
}
