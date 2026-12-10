<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Settings\Data\StringChoiceOptionData;

/**
 * The text options of a choice setting, in declaration order.
 *
 * @deprecated
 */
#[TypeScript]
final class StringChoiceConstraintsData extends Data implements CatalogueConstraint
{
    /**
     * @param  list<StringChoiceOptionData>  $options
     */
    public function __construct(
        #[DataCollectionOf(StringChoiceOptionData::class)]
        public readonly array $options,
        #[LiteralTypeScriptType("'stringChoice'")]
        public readonly string $type = 'stringChoice',
    ) {}

}
