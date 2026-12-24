<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way the agents may act in a chat shared with another place, with the action that chooses it.
 */
#[TypeScript]
final class ChatWorkOptionData extends JournalData
{
    /**
     * @param  PageActionData  $action
     * @param  bool  $isChosen
     * @param  Option<string>  $line  what choosing it opens to the other place, under its name
     */
    public function __construct(
        public readonly PageActionData $action,
        public readonly bool $isChosen,
        public readonly Option $line = new None(),
    ) {}
}
