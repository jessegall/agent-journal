<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One automation with its chat, as its own page shows them.
 */
#[TypeScript]
final class ChatAutomationReaderData extends JournalData
{
    /**
     * @param  ChatAutomationData  $automation
     * @param  Option<string>  $shownText  what it says, with the records it names by their number
     * @param  bool  $canChange
     */
    public function __construct(
        public readonly ChatAutomationData $automation,
        public readonly Option $shownText,
        public readonly bool $canChange,
    ) {}
}
