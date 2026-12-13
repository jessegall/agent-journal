<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new question is made with.
 */
final class CreateQuestionData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(60)]
        public readonly string $title,
        #[Present]
        public readonly string $context,
    ) {}
}
