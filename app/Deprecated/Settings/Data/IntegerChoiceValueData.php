<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueValue;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen whole-number option of a choice setting.
 *
 * @deprecated
 */
#[TypeScript]
final class IntegerChoiceValueData extends Data implements CatalogueValue
{
    public function __construct(
        #[MapName('value')]
        public readonly int $selectedKey,
        #[LiteralTypeScriptType("'integerChoice'")]
        public readonly string $type = 'integerChoice',
    ) {}

    public function formText(): string
    {
        return (string) $this->selectedKey;
    }
}
