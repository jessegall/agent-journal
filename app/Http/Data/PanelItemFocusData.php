<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The mark of an item an agent has in focus: a dot that moves while the agent works, and since when it is on it.
 */
#[TypeScript]
final class PanelItemFocusData extends JournalData
{
    /**
     * @param  string  $label  what a screen reader says of the dot
     * @param  bool  $isWorking
     * @param  Option<string>  $since  none when the journal does not know
     */
    public function __construct(
        public readonly string $label,
        public readonly bool $isWorking,
        public readonly Option $since,
    ) {}
}
