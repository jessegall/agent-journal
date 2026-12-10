<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueValue;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen text option of a choice setting.
 *
 * @deprecated
 */
#[TypeScript]
final class StringChoiceValueData extends Data implements CatalogueValue
{
    public function __construct(
        #[MapName('value')]
        public readonly string $selectedKey,
        #[LiteralTypeScriptType("'stringChoice'")]
        public readonly string $type = 'stringChoice',
    ) {}

    public function formText(): string
    {
        return $this->selectedKey;
    }
}
