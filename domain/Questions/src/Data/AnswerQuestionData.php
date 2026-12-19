<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The answer given to a question.
 */
final class AnswerQuestionData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(20000)]
        public readonly string $answer,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $answer): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
