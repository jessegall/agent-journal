<?php

declare(strict_types=1);

namespace App\Engine\States\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A moment a hook reports, by the hook event a provider sends for it; a state answers it with on<Moment>. A waiter
 * beside a terminal's program sends WakeRequested every two seconds, and the two subagent moments are those of a native
 * child.
 */
enum HookType: string
{
    use ComparesSelf;
    case SessionStarted = 'SessionStart';
    case SessionResumed = 'SessionResume';
    case PromptSubmitted = 'UserPromptSubmit';
    case ToolRequested = 'PreToolUse';
    case ToolFinished = 'PostToolUse';
    case StopRequested = 'Stop';
    case SessionEnded = 'SessionEnd';
    case WakeRequested = 'Wake';
    case SubagentStarted = 'SubagentStart';
    case SubagentStopped = 'SubagentStop';
}
