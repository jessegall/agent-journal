<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\States\Enums\HookType;

/**
 * The script language in one page, as an agent reads it before it writes a script.
 */
final readonly class ScriptLanguageGuide
{
    private const string TEXT = <<<'GUIDE'
        A script holds one or more handlers. A handler starts with ON and ends with END:

        ON PromptSubmitted
          IF hook.prompt.text == "deploy"
            YIELD "Read the rollout checklist first."
          ELSE
            YIELD "Say what you are about to change."
          END
        END

        Triggers: a hook by its name, ON EVENT and the class of an event, or NativeHookObserved for every hook.

        Statements, one to a line:
        - YIELD "text" gives the agent a line to read. At a stop it goes on with that line.
        - IF condition, ELSE, END. They nest four deep.
        - REQUIRE condition ends the handler there when the condition does not hold.
        - DISPATCH Command(name: value, other: value) runs a command of the journal.

        Conditions: == and != compare two values. AND, OR, NOT and parentheses join them. A field alone holds when it has a
        value. There is no operator for a part of a text.

        Fields of a hook: hook.event, hook.tool, hook.prompt.text, hook.shell.command, hook.stop.closingWords and
        hook.stop.isAfterRefusedStop. Fields of an event: event. and the name of one of its values.

        A text stands in double quotes. A line that starts with # is a note.
        GUIDE;

    /**
     * The guide, with the hooks a script can handle today.
     */
    public static function text(): string
    {
        $names = array_column(HookType::cases(), 'name');
        $hooks = implode(', ', $names);

        return self::TEXT."\n\nHooks: {$hooks}.";
    }
}
