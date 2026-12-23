<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\PageActionData;
use Domain\Automation\AutomationDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One automation and its chat, together with the choices of its editor.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class ChatAutomationReaderData extends JournalData
{
    public function __construct(
        public readonly ChatAutomationsData $choices,
        public readonly ChatAutomationData $automation,
        public readonly string $chat,
        public readonly string $readerLabel,
        public readonly string $menuLabel,
        public readonly PageActionData $openChat,
        public readonly string $maker,
    ) {}
}
