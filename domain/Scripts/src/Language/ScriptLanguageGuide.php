<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Data\ScriptNameData;
use Domain\Scripts\Data\ScriptValueData;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Data\ScriptWordData;
use Illuminate\Container\Container;

/**
 * The script language in one page, as an agent reads it before it writes a script: the order of a script, then every
 * word, comparison, trigger, command, scope, fixed set and page the enabled domains register, each with its help.
 */
final readonly class ScriptLanguageGuide
{
    /**
     * The guide, built whole from what is registered now.
     */
    public static function text(): string
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);
        $sections = self::sectionsOf(ScriptVocabularyData::ofLanguage($registry));

        return implode("\n\n", $sections);
    }

    /**
     * Each section of the guide that has lines, the order first.
     *
     * @param  ScriptVocabularyData  $language
     * @return list<string>
     */
    private static function sectionsOf(ScriptVocabularyData $language): array
    {
        $statements = array_map(self::wordLineOf(...), $language->keywords);
        $comparisons = array_map(self::wordLineOf(...), $language->comparisons);
        $triggers = array_map(self::triggerLineOf(...), $language->triggers);
        $commands = array_map(self::commandLineOf(...), $language->commands);

        return [
            __('scripts.language.guide.order'),
            ...self::listOf(__('scripts.language.guide.statements'), $statements),
            ...self::listOf(__('scripts.language.guide.comparisons'), $comparisons),
            ...self::listOf(__('scripts.language.guide.triggers'), $triggers),
            ...self::listOf(__('scripts.language.guide.commands'), $commands),
            ...self::listOf(__('scripts.language.guide.scopes'), self::plainLinesOf($language->scopes)),
            ...self::listOf(__('scripts.language.guide.fixed_sets'), self::plainLinesOf($language->enums)),
            ...self::listOf(__('scripts.language.guide.pages'), self::plainLinesOf($language->pages)),
        ];
    }

    /**
     * A heading with its lines, as a list of one section; no section when there are no lines.
     *
     * @param  string  $heading
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function listOf(string $heading, array $lines): array
    {
        if ($lines === []) {
            return [];
        }

        return [
            $heading."\n".implode("\n", $lines),
        ];
    }

    /**
     * A word or a comparison with its help.
     */
    private static function wordLineOf(ScriptWordData $word): string
    {
        return "- {$word->words}: {$word->help}";
    }

    /**
     * A trigger with the name a block reads its values by and each value with its type and help.
     */
    private static function triggerLineOf(ScriptNameData $trigger): string
    {
        $values = array_map(self::triggerValueLineOf(?, $trigger), $trigger->values);

        return "- {$trigger->name}\n".implode("\n", $values);
    }

    /**
     * One value of a trigger, read by the name a block gives the trigger's values, with its type and help.
     */
    private static function triggerValueLineOf(ScriptValueData $value, ScriptNameData $trigger): string
    {
        $path = implode('.', [...$trigger->valuesName, $value->name]);

        return self::valueLineOf($path, $value);
    }

    /**
     * A command with each value it takes, its type and help.
     */
    private static function commandLineOf(ScriptNameData $command): string
    {
        $values = array_map(static fn (ScriptValueData $value): string => self::valueLineOf($value->name, $value), $command->values);

        return "- {$command->name}\n".implode("\n", $values);
    }

    /**
     * One value with its type and help, under its trigger or command.
     */
    private static function valueLineOf(string $name, ScriptValueData $value): string
    {
        $line = "    {$name} ({$value->type})";

        return $value->help->map(static fn (string $help): string => "{$line}: {$help}")->getOrElse($line);
    }

    /**
     * Each name on a line of its own.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function plainLinesOf(array $names): array
    {
        return array_map(static fn (string $name): string => "- {$name}", $names);
    }
}
