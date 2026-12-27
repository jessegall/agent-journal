<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One automation with its chat, as its own page shows them.
 */
#[TypeScript]
final class ChatAutomationReaderData extends JournalData
{
    /**
     * @param  ChatAutomationsData  $automations
     * @param  ChatAutomationData  $automation
     * @param  Option<string>  $shownText  what it says, with the records it names by their number
     * @param  string  $chat
     * @param  Option<DriverMarkData>  $chatMark  the mark of the agent in the chat
     * @param  string  $readerLabel
     * @param  string  $menuLabel
     * @param  PageActionData  $openChat
     * @param  string  $maker
     */
    public function __construct(
        public readonly ChatAutomationsData $automations,
        public readonly ChatAutomationData $automation,
        public readonly Option $shownText,
        public readonly string $chat,
        public readonly Option $chatMark,
        public readonly string $readerLabel,
        public readonly string $menuLabel,
        public readonly PageActionData $openChat,
        public readonly string $maker,
        public readonly AutomationLimitsData $limits,
    ) {}
}
