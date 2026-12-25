<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something about a record as a button beside its settings, such as the chat it stands in: its name, its value and what
 * can be done with it. A single action runs at once, more stand in a menu.
 */
#[TypeScript]
final class ReaderPillData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<PageActionData>  $actions
     * @param  Option<string>  $value  none for something that is not set
     * @param  Option<string>  $detail  what stands quietly beside the value
     * @param  Option<Icon>  $icon
     * @param  Option<DriverMarkData>  $mark  the mark of an agent's driver, in place of the icon
     * @param  Option<string>  $emptyLabel  what the button says while there is no value; its name when left out
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
        public readonly Option $value = new None(),
        public readonly Option $detail = new None(),
        public readonly Option $icon = new None(),
        public readonly Option $mark = new None(),
        public readonly Option $emptyLabel = new None(),
    ) {}
}
