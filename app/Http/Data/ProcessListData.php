<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A list of processes: those that run, those that wait and those that ended lately, with how many places are taken.
 */
#[TypeScript]
final class ProcessListData extends JournalData
{
    /**
     * The key of the processes that ended, by which a page says how many pages of them it shows.
     */
    public const string ENDED = 'ended';

    /**
     * @param  list<ProcessItemData>  $items
     * @param  string  $slots
     * @param  bool  $hasOlder  whether more ended before the last one of the list
     * @param  string  $emptyText
     * @param  Option<string>  $openedId  the process the address names, which stands open; none without one
     */
    public function __construct(
        #[DataCollectionOf(ProcessItemData::class)]
        public readonly array $items,
        public readonly string $slots,
        public readonly bool $hasOlder,
        public readonly string $emptyText,
        public readonly Option $openedId,
    ) {}
}
