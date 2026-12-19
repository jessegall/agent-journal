<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The lock of an actor on a project's folder: the name the actor goes by, shown to whoever is refused the folder.
 */
final class CreateStorageLockData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $holderName,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $holderName): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
