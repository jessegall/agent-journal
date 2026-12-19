<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The fingerprint of the contents its owner saw and agreed to lose with the storage.
 */
final class DeleteProjectStorageData extends CommandData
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
