<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The answer given to a question.
 */
final class AnswerQuestionData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(20000)]
        public readonly string $answer,
    ) {}
}
