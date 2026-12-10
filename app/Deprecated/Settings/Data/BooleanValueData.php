<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueValue;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An on-or-off setting's value.
 *
 * @deprecated
 */
#[TypeScript]
final class BooleanValueData extends Data implements CatalogueValue
{
    public function __construct(
        #[MapName('value')]
        public readonly bool $isEnabled,
        #[LiteralTypeScriptType("'boolean'")]
        public readonly string $type = 'boolean',
    ) {}

    public function formText(): string
    {
        if ($this->isEnabled) {
            return '1';
        }

        return '0';
    }
}
