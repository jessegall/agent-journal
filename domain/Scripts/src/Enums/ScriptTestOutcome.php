<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a script does with a hook: nothing, give the agent a line or run a command, or refuse the hook.
 */
#[TypeScript]
enum ScriptTestOutcome: string
{
    case Nothing = 'nothing';
    case Output = 'output';
    case Refusal = 'refusal';

    /**
     * The outcome in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Nothing => 'nothing',
            self::Output => 'a line for the agent or a command',
            self::Refusal => 'a refusal',
        };
    }
}
