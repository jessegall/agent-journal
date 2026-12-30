<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The values a Store panel shows beside a script, an agent or the settings.
 */
#[TypeScript]
final class ScriptStorePanelData extends JournalData
{
    /**
     * @param  string  $emptyLine  what the panel says while nothing is kept
     * @param  Option<string>  $moreLine  how many more values there are; none when all of them show
     * @param  list<ScriptStoreItemData>  $items
     */
    public function __construct(
        public readonly string $emptyLine,
        public readonly Option $moreLine,
        #[DataCollectionOf(ScriptStoreItemData::class)]
        public readonly array $items,
    ) {}

    /**
     * How many values the panel leaves out, in words; none when it shows them all.
     *
     * @param  int  $count
     * @return Option<string>
     */
    public static function moreLineOf(int $count): Option
    {
        return Option::when($count > 0, static fn (): string => trans_choice('scripts.store_panel.more_values', $count));
    }
}
