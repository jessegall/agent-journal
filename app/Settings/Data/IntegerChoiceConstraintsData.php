<?php

declare(strict_types=1);

namespace App\Settings\Data;

use App\Settings\Contracts\ChoiceConstraints;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The whole-number options of a choice setting, in declaration order.
 */
#[TypeScript]
final class IntegerChoiceConstraintsData extends Data implements ChoiceConstraints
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

    public function formOptions(): array
    {
        return array_map($this->formOptionOf(...), $this->options);
    }

    private function formOptionOf(IntegerChoiceOptionData $option): StringChoiceOptionData
    {
        return StringChoiceOptionData::from(['value' => (string) $option->optionKey, 'label' => $option->label]);
    }
}
