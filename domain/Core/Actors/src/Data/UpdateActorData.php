<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The name an actor goes by.
 */
final class UpdateActorData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
