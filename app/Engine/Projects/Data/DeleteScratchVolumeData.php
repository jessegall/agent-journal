<?php

declare(strict_types=1);

namespace App\Engine\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The digest of the contents the user saw and agreed to lose.
 */
final class DeleteScratchVolumeData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $agreedDigest,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $agreedDigest): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
