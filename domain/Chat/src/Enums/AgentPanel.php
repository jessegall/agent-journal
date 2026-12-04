<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A panel of an agent that the chat page opens beside the chat when its address asks for it.
 */
#[TypeScript]
enum AgentPanel: string
{
    case Terminal = 'terminal';
    case Activity = 'activity';
}
