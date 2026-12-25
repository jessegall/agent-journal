<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a chapter of a book is made and changed with.
 */
final class BookChapterData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
