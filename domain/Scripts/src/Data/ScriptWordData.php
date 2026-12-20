<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptCondition;
use Domain\Scripts\Contracts\ScriptKeyword;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A word of the script language with one line of help, such as SEND or IS EMPTY.
 */
#[TypeScript]
final class ScriptWordData extends JournalData
{
    public function __construct(
        public readonly string $words,
        public readonly string $help,
    ) {}

    /**
     * A keyword with its help.
     */
    public static function fromScriptKeyword(ScriptKeyword $keyword): self
    {
        return self::from([
            'words' => Keyword::of($keyword)->words,
            'help' => $keyword->help(),
        ]);
    }

    /**
     * A comparison with its help.
     */
    public static function fromScriptCondition(ScriptCondition $condition): self
    {
        return self::from([
            'words' => Condition::of($condition)->phrase,
            'help' => $condition->help(),
        ]);
    }
}
