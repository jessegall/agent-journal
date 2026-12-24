<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One automation with its chat, as its own page shows them.
 */
#[TypeScript]
final class ChatAutomationReaderData extends JournalData
{
    public function __construct(
        public readonly ChatAutomationsData $automations,
        public readonly ChatAutomationData $automation,
        public readonly string $chat,
        public readonly string $readerLabel,
        public readonly string $menuLabel,
        public readonly PageActionData $openChat,
        public readonly string $maker,
    ) {}
}
