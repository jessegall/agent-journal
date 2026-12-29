<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new record is made with.
 */
final class CreateLoanData extends CommandData
{
    public function __construct(
        public readonly string $shelfId,
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
    ) {}

    /**
     * The values checked by their rules.
     */
    public static function new(string $shelfId, string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
