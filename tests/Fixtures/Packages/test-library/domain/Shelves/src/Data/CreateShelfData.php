<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Shelves\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new record is made with.
 */
final class CreateShelfData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
    ) {}

    /**
     * The values checked by their rules.
     */
    public static function new(string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
