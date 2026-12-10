<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueValue;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A whole-number setting's value.
 *
 * @deprecated
 */
#[TypeScript]
final class IntegerValueData extends Data implements CatalogueValue
{
    public function __construct(
        #[MapName('value')]
        public readonly int $settingNumber,
        #[LiteralTypeScriptType("'integer'")]
        public readonly string $type = 'integer',
    ) {}

    public function formText(): string
    {
        return (string) $this->settingNumber;
    }
}
