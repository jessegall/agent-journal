<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The design system chosen for the journal, with those that can be chosen.
 */
#[TypeScript]
final class SystemChoiceData extends JournalData
{
    /**
     * @param  string  $value  the id of the chosen one, empty for none
     * @param  list<SystemOptionData>  $options
     * @param  string  $save
     * @param  string  $newHref
     */
    public function __construct(
        public readonly string $value,
        #[DataCollectionOf(SystemOptionData::class)]
        public readonly array $options,
        public readonly string $save,
        public readonly string $newHref,
    ) {}
}
