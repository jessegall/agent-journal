<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who a record can go to or be shared with, in a dialog that finds one by its name. Of several each choice is saved at
 * once; of one the button at the end sends it.
 */
#[TypeScript]
final class RecordReceiversData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $line  which record it is about
     * @param  string  $searchLabel
     * @param  list<ReceiverGroupData>  $groups
     * @param  string  $emptyLabel  what stands there when the words find nobody
     * @param  string  $action  the address that takes the choice
     * @param  bool  $takesSeveral
     * @param  Option<string>  $submitLabel  the button that sends the one that is chosen
     * @param  Option<string>  $clearLabel  the button that takes every choice away
     * @param  Option<string>  $keepLabel  the box that has the one who had it still find it
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly string $searchLabel,
        #[DataCollectionOf(ReceiverGroupData::class)]
        public readonly array $groups,
        public readonly string $emptyLabel,
        public readonly string $action,
        public readonly bool $takesSeveral = false,
        public readonly Option $submitLabel = new None(),
        public readonly Option $clearLabel = new None(),
        public readonly Option $keepLabel = new None(),
    ) {}
}
