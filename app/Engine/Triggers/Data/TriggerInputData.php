<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Data\JournalData;
use App\Engine\Triggers\Enums\TriggerInputType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of the form of a trigger.
 */
#[TypeScript]
final class TriggerInputData extends JournalData
{
    /**
     * @param  string  $name  the name the value is saved under
     * @param  string  $label
     * @param  TriggerInputType  $type
     * @param  bool  $isList  whether it holds several values
     * @param  bool  $isRequired
     * @param  bool  $isCode
     * @param  bool  $isDotted
     * @param  bool  $hasPlurals
     * @param  bool  $isExample
     * @param  list<TriggerChoiceData>  $choices
     * @param  string  $about  what an agent gives
     * @param  Option<string>  $dependsOn  the field whose value narrows the choices; none when none does
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly TriggerInputType $type,
        public readonly bool $isList,
        public readonly bool $isRequired,
        public readonly bool $isCode,
        public readonly bool $isDotted,
        public readonly bool $hasPlurals,
        public readonly bool $isExample,
        #[DataCollectionOf(TriggerChoiceData::class)]
        public readonly array $choices,
        public readonly string $about,
        public readonly Option $dependsOn = new None(),
    ) {}
}
