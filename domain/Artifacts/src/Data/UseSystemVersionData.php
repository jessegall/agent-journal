<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The version of a design system the page showed as its newest.
 */
final class UseSystemVersionData extends CommandData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
