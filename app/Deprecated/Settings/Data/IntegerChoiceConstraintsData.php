<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Settings\Data\IntegerChoiceOptionData;

/**
 * The whole-number options of a choice setting, in declaration order.
 *
 * @deprecated
 */
#[TypeScript]
final class IntegerChoiceConstraintsData extends Data implements CatalogueConstraint
{
    /**
     * @param  list<IntegerChoiceOptionData>  $options
     */
    public function __construct(
        #[DataCollectionOf(IntegerChoiceOptionData::class)]
        public readonly array $options,
        #[LiteralTypeScriptType("'integerChoice'")]
        public readonly string $type = 'integerChoice',
    ) {}

}
