<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands around an automation of a chat on its page and stays the same as it changes: its chat, who made it and
 * what its fields may hold.
 */
#[TypeScript]
final class ChatAutomationHomeData extends JournalData
{
    /**
     * @param  string  $place
     * @param  string  $chat
     * @param  Option<DriverMarkData>  $chatMark  the mark of the agent in the chat
     * @param  string  $readerLabel
     * @param  string  $menuLabel
     * @param  PageActionData  $openChat
     * @param  string  $maker
     * @param  AutomationLimitsData  $limits
     */
    public function __construct(
        public readonly string $place,
        public readonly string $chat,
        public readonly Option $chatMark,
        public readonly string $readerLabel,
        public readonly string $menuLabel,
        public readonly PageActionData $openChat,
        public readonly string $maker,
        public readonly AutomationLimitsData $limits,
    ) {}
}
