<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\ScriptCondition;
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
     * The guide, with a line for each statement, comparison and trigger the enabled domains add.
     */
    public static function text(): string
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);
        $statementLines = array_map(self::lineOf(...), $registry->keywords());
        $statements = implode("\n", $statementLines);
        $triggerLines = array_map(self::triggerLineOf(...), $registry->triggers());
        $triggers = implode("\n", $triggerLines);

        $comparisonLines = array_map(self::comparisonLineOf(...), $registry->conditions());
        $comparisons = implode("\n", $comparisonLines);

        return __('scripts.language.guide.text', [
            'statements' => $statements,
            'comparisons' => $comparisons,
            'triggers' => $triggers,
        ]);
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

    /**
     * The guide's line about one comparison or question: its words and what it asks.
     */
    private static function comparisonLineOf(ScriptCondition $condition): string
    {
        $words = implode(' ', $condition::words());

        return __('scripts.language.guide.comparison_line', ['words' => $words, 'help' => $condition->help()]);
    }
}
