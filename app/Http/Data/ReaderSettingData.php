<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting of a record drawn as a dropdown, such as an agent's model; choosing a value saves it at once.
 */
#[TypeScript]
final class ReaderSettingData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReaderChoiceData>  $choices
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderChoiceData::class)]
        public readonly array $choices,
    ) {}
}
