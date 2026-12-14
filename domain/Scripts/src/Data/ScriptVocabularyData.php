<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptRegistry;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of the script language the editor highlights and completes: its keywords and the triggers a handler
 * names after ON.
 */
#[TypeScript]
final class ScriptVocabularyData extends JournalData
{
    /**
     * @param  list<string>  $keywords
     * @param  list<string>  $hooks
     */
    public function __construct(
        public readonly array $keywords,
        public readonly array $hooks,
    ) {}

    /**
     * The language as the parser reads it, with the words the enabled domains add.
     */
    public static function ofLanguage(ScriptRegistry $registry): self
    {
        $triggerNames = array_map(self::namesOf(...), $registry->triggers());
        $hooks = array_merge([], ...$triggerNames);
        $keywordWords = array_map(self::wordsOf(...), $registry->keywords());
        $words = array_merge([], ...$keywordWords);
        $distinctWords = array_unique($words);
        $keywords = array_values($distinctWords);

        return self::from(['keywords' => $keywords, 'hooks' => $hooks]);
    }

    /**
     * The words of a keyword and those its syntax adds.
     *
     * @param  ScriptKeyword  $keyword
     * @return list<string>
     */
    private static function wordsOf(ScriptKeyword $keyword): array
    {
        return [
            $keyword::words(),
            ...$keyword->syntax()->addedWords(),
        ];
    }

    /**
     * The names a script may give a trigger after ON: its last part and its full name.
     *
     * @param  RegisteredTrigger  $registered
     * @return list<string>
     */
    private static function namesOf(RegisteredTrigger $registered): array
    {
        return [
            $registered->trigger::key(),
            $registered->name(),
        ];
    }
}
