<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Triggers\Data\TriggerPluralData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The forms of each word of a trigger.
 */
#[TypeScript]
final class TriggerPluralsData extends JournalData
{
    /**
     * @param  list<TriggerPluralData>  $plurals
     */
    public function __construct(
        #[DataCollectionOf(TriggerPluralData::class)]
        public readonly array $plurals,
    ) {}
}
