<?php

declare(strict_types=1);

namespace App\Engine\States\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A moment a hook reports, by the hook event a provider sends for it; a state answers it with on<Moment>.
 * WakeRequested is no moment of a program: the waiter beside a program in a terminal sends it every two seconds, and a
 * state answers it while work waits for the agent.
 */
enum HookType: string
{
    use ComparesSelf;
    case SessionStarted = 'SessionStart';
    case PromptSubmitted = 'UserPromptSubmit';
    case ToolRequested = 'PreToolUse';
    case ToolFinished = 'PostToolUse';
    case StopRequested = 'Stop';
    case SessionEnded = 'SessionEnd';
    case WakeRequested = 'Wake';
}
