<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Marks an id the journal does not make, such as a Docker container's, the driver's or the caller's request key, so
 * it is text of at most 255 characters with no format the journal can check; the source names who makes it.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ExternalId extends CustomValidationAttribute
{
    private const int LENGTH_LIMIT = 255;

    public function __construct(public readonly string $source) {}

    /**
     * @return list<string>
     */
    public function getRules(ValidationPath $path): array
    {
        return [
            'string',
            'max:'.self::LENGTH_LIMIT,
        ];
    }
}
