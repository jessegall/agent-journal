<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\ScriptRegistry;
use App\Engine\States\Enums\HookType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of the script language the editor highlights and completes: its keywords and the hook moments a handler
 * names after ON.
 */
#[TypeScript]
final class ScriptVocabularyData extends JournalData
{
    /**
     * The words of a handler the parser reads before its statements.
     */
    private const array HANDLER_WORDS = [
        'ON',
        'EVENT',
        'STOP',
        'END',
    ];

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
        $hooks = array_map(self::nameOf(...), HookType::cases());
        $keywordWords = array_map(self::wordsOf(...), $registry->keywords());
        $words = array_merge(self::HANDLER_WORDS, ...$keywordWords);
        $distinctWords = array_unique($words);
        $keywords = array_values($distinctWords);

        return self::from(['keywords' => $keywords, 'hooks' => $hooks]);
    }

    /**
     * The words of a keyword and those its syntax adds.
     *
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
     * The name a script gives a hook moment.
     */
    private static function nameOf(HookType $hookType): string
    {
        return $hookType->name;
    }
}
