<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptCondition;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Language\RegisteredDispatch;
use Domain\Scripts\Language\RegisteredEnum;
use Domain\Scripts\Language\RegisteredPage;
use Domain\Scripts\Language\RegisteredScope;
use Domain\Scripts\Language\RegisteredTrigger;
use Domain\Scripts\Language\ScriptRegistry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script language as the editor offers it: every word with its help, the comparisons, the triggers and commands
 * with their values, and the scopes, pages and fixed sets the enabled domains add.
 */
#[TypeScript]
final class ScriptVocabularyData extends JournalData
{
    /**
     * @param  list<ScriptWordData>  $keywords
     * @param  list<ScriptWordData>  $comparisons
     * @param  list<string>  $grammarWords  the words that close a block, name a value or join conditions
     * @param  list<ScriptNameData>  $triggers
     * @param  list<ScriptNameData>  $commands
     * @param  list<string>  $scopes
     * @param  list<string>  $pages
     * @param  list<string>  $enums  each value of each fixed set by its full name
     */
    public function __construct(
        #[DataCollectionOf(ScriptWordData::class)]
        public readonly array $keywords,
        #[DataCollectionOf(ScriptWordData::class)]
        public readonly array $comparisons,
        public readonly array $grammarWords,
        #[DataCollectionOf(ScriptNameData::class)]
        public readonly array $triggers,
        #[DataCollectionOf(ScriptNameData::class)]
        public readonly array $commands,
        public readonly array $scopes,
        public readonly array $pages,
        public readonly array $enums,
    ) {}

    /**
     * The language with what the enabled domains add.
     */
    public static function ofLanguage(ScriptRegistry $registry): self
    {
        $enumValues = array_map(
            static fn (RegisteredEnum $enum): array => array_keys($enum->values()),
            $registry->enums(),
        );

        return self::from([
            'keywords' => array_map(self::keywordOf(...), $registry->keywords()),
            'comparisons' => array_map(self::comparisonOf(...), $registry->conditions()),
            'grammarWords' => ScriptGrammarWord::words(),
            'triggers' => array_map(self::triggerOf(...), $registry->triggers()),
            'commands' => array_map(self::commandOf(...), $registry->commands()),
            'scopes' => array_map(static fn (RegisteredScope $scope): string => $scope->name(), $registry->scopes()),
            'pages' => array_map(static fn (RegisteredPage $page): string => $page->name(), $registry->pages()),
            'enums' => array_merge([], ...$enumValues),
        ]);
    }

    /**
     * A keyword with its help.
     */
    private static function keywordOf(ScriptKeyword $keyword): ScriptWordData
    {
        return ScriptWordData::from([
            'words' => Keyword::of($keyword)->words,
            'help' => $keyword->help(),
        ]);
    }

    /**
     * A comparison with its help.
     */
    private static function comparisonOf(ScriptCondition $condition): ScriptWordData
    {
        return ScriptWordData::from([
            'words' => Condition::of($condition)->phrase,
            'help' => $condition->help(),
        ]);
    }

    /**
     * A trigger with the values a block reads.
     */
    private static function triggerOf(RegisteredTrigger $registered): ScriptNameData
    {
        $word = WordOf::of($registered->trigger);
        $values = Reflector::of($word->values)->properties();

        return ScriptNameData::from([
            'name' => $registered->name(),
            'key' => $word->key,
            'valuesName' => $registered->valuesName(),
            'values' => ScriptValueData::collect($values),
        ]);
    }

    /**
     * A command with the values a DISPATCH names.
     */
    private static function commandOf(RegisteredDispatch $registered): ScriptNameData
    {
        $word = WordOf::of($registered->command);
        $values = Reflector::of($word->values)->properties();

        return ScriptNameData::from([
            'name' => $registered->name(),
            'key' => $registered->key(),
            'values' => ScriptValueData::collect($values),
        ]);
    }
}
