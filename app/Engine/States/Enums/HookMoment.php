<?php

declare(strict_types=1);

namespace App\Engine\States\Enums;

/**
 * A moment a hook reports, by the hook event a provider sends for it; a state answers it with on<Moment>.
 */
enum HookMoment: string
{
    case SessionStarted = 'SessionStart';
    case PromptSubmitted = 'UserPromptSubmit';
    case ToolRequested = 'PreToolUse';
    case ToolFinished = 'PostToolUse';
    case StopRequested = 'Stop';
    case SessionEnded = 'SessionEnd';

    /**
     * The method a state answers this moment with.
     */
    public function method(): string
    {
        return 'on'.$this->name;
    }
}
