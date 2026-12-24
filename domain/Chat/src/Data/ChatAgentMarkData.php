<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use Domain\Chat\Enums\ChatAgentStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent of a chat as the chat's tab and its list item show it: its name, its driver's mark, its status, and a
 * line that says it in words.
 */
#[TypeScript]
final class ChatAgentMarkData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly ChatAgentStatus $status,
        public readonly string $line,
    ) {}
}
