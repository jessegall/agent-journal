<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Marks an id the journal does not make, such as a Docker container's or a provider's session id: text of at most 255
 * characters with no format the journal can check; the source names who makes it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ExternalId extends CustomValidationAttribute
{
    /**
     * The length limit.
     */
    private const int LENGTH_LIMIT = 255;

    public function __construct(public readonly string $madeBy) {}

    /**
     * The rules that check the id is text of the allowed length.
     *
     * @param  ValidationPath  $path
     * @return list<string>
     */
    #[Override]
    public function getRules(ValidationPath $path): array
    {
        return [
            'string',
            'max:'.self::LENGTH_LIMIT,
        ];
    }
}
