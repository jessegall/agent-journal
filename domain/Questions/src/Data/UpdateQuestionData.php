<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Questions\Enums\QuestionStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a question; a field left out is not changed.
 */
final class UpdateQuestionData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(60)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $context = new Optional(),
        public readonly QuestionStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $context = new Optional(),
        QuestionStatus|Optional $status = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromQuestionStatus(QuestionStatus $status): self
    {
        return self::new(status: $status);
    }
}
