<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The types of token a script is written in.
 */
enum ScriptTokenType
{
    use ComparesSelf;
    /**
     * A name, or names joined by dots, such as hook.tool; a keyword is one too.
     */
    case Name;

    /**
     * Any other word, such as a number, true, false or null.
     */
    case Word;

    /**
     * A text in double quotes.
     */
    case Text;

    /**
     * A text whose closing quote is missing.
     */
    case UnclosedText;

    case Symbol;
    case Comment;
    case LineBreak;

    /**
     * A character that means nothing in a script.
     */
    case Unreadable;
}
