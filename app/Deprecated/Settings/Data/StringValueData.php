<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueValue;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A text setting's value.
 *
 * @deprecated
 */
#[TypeScript]
final class StringValueData extends Data implements CatalogueValue
{
    public function __construct(
        #[MapName('value')]
        public readonly string $settingText,
        #[LiteralTypeScriptType("'string'")]
        public readonly string $type = 'string',
    ) {}

    public function formText(): string
    {
        return $this->settingText;
    }
}
