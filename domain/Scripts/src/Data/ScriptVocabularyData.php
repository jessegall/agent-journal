<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Language\RegisteredEnum;
use Domain\Scripts\Language\RegisteredPage;
use Domain\Scripts\Language\RegisteredScope;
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
            'keywords' => $registry->keywords(),
            'comparisons' => $registry->conditions(),
            'grammarWords' => ScriptGrammarWord::words(),
            'triggers' => $registry->triggers(),
            'commands' => $registry->commands(),
            'scopes' => array_map(static fn (RegisteredScope $scope): string => $scope->name(), $registry->scopes()),
            'pages' => array_map(static fn (RegisteredPage $page): string => $page->name(), $registry->pages()),
            'enums' => array_merge([], ...$enumValues),
        ]);
    }
}
