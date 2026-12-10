<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The shortest and longest text a setting accepts, in UTF-8 bytes.
 *
 * @deprecated
 */
#[TypeScript]
final class StringConstraintsData extends Data implements CatalogueConstraint
{
    public function __construct(
        public readonly int $minimumLength,
        public readonly int $maximumLength,
        #[LiteralTypeScriptType("'string'")]
        public readonly string $type = 'string',
    ) {}
}
