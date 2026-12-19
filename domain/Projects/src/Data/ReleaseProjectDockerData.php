<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The container that stopped, as Docker names it, whose folder Docker stores are released.
 */
final class ReleaseProjectDockerData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $container,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $container): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
