<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * Old words of a file and the words that take their place.
 */
final class TextEditData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $old,
        public readonly string $new,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $old, string $new): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
