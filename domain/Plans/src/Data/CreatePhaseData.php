<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new phase is made with: its title and what is true when it is done.
 */
final class CreatePhaseData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Present]
        public readonly string $goal,
    ) {}
}
