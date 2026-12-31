<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chat that goes with the editor: its name, and the agent in it that reads what is sent.
 */
#[TypeScript]
final class CodeChatData extends JournalData
{
    /**
     * @param  string  $inboxId
     * @param  string  $label
     * @param  Option<string>  $agentName  none for a chat without an agent
     */
    public function __construct(
        public readonly string $inboxId,
        public readonly string $label,
        public readonly Option $agentName,
    ) {}
}
