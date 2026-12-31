<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One trigger as it can be chosen, with the fields its condition takes.
 */
#[TypeScript]
final class TriggerFormData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $group  the words of the group it is offered in
     * @param  Icon  $icon
     * @param  list<TriggerInputData>  $inputs
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $group,
        public readonly Icon $icon,
        #[DataCollectionOf(TriggerInputData::class)]
        public readonly array $inputs,
    ) {}
}
