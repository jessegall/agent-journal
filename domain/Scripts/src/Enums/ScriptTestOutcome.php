<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a script does with a hook: nothing, give the agent a line or run a command, or refuse the hook.
 */
#[TypeScript]
enum ScriptTestOutcome: string
{
    use ComparesSelf;
    case Nothing = 'nothing';
    case Output = 'output';
    case Refusal = 'refusal';

    /**
     * The outcome in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Nothing => __('scripts.test_outcome.label.nothing'),
            self::Output => __('scripts.test_outcome.label.a_line_for'),
            self::Refusal => __('scripts.test_outcome.label.a_refusal'),
        };
    }
}
