<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new question is made with.
 */
final class CreateQuestionData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(60)]
        public readonly string $title,
        #[Present]
        public readonly string $context,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title, string $context): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
