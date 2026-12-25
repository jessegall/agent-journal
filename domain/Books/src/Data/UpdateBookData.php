<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Books\Enums\BookType;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * The changes to a book; a field left out is not changed.
 */
final class UpdateBookData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        #[Present, Max(400)]
        public readonly string|Optional $summary = new Optional(),
        public readonly BookType|Optional $type = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $summary = new Optional(),
        BookType|Optional $type = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
