<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptRegistry;
use Illuminate\Container\Container;

/**
 * The script language in one page, as an agent reads it before it writes a script.
 */
final readonly class ScriptLanguageGuide
{
    /**
     * The guide, with a line for each statement and each trigger the enabled domains add.
     */
    public static function text(): string
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);
        $statementLines = array_map(self::lineOf(...), $registry->keywords());
        $statements = implode("\n", $statementLines);
        $triggerLines = array_map(self::triggerLineOf(...), $registry->triggers());
        $triggers = implode("\n", $triggerLines);

        return __('scripts.language.guide.text', ['statements' => $statements, 'triggers' => $triggers]);
    }

    /**
     * The guide's line about one trigger: its full name and the values a handler reads.
     */
    private static function triggerLineOf(RegisteredTrigger $registered): string
    {
        $properties = Reflector::of($registered->trigger->values())->properties();
        $valuesName = $registered->valuesName();
        $values = array_map(static fn (ReflectedProperty $property): string => "{$valuesName}.{$property->name()}", $properties);
        $valueList = implode(', ', $values);

        return __('scripts.language.guide.trigger_line', ['name' => $registered->name(), 'values' => $valueList]);
    }

    /**
     * The guide's line about one statement.
     */
    private static function lineOf(ScriptKeyword $keyword): string
    {
        return "- {$keyword->help()}";
    }
}
