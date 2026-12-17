<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A word of the script grammar that is no statement or comparison of its own: it closes a block, names a value or joins
 * conditions.
 */
enum ScriptGrammarWord: string
{
    use ComparesSelf;

    case End = 'END';
    case Else = 'ELSE';
    case As = 'AS';
    case In = 'IN';
    case And = 'AND';
    case Or = 'OR';
    case Not = 'NOT';

    /**
     * Every word of the grammar as it is written.
     *
     * @return list<string>
     */
    public static function words(): array
    {
        return array_column(self::cases(), 'value');
    }
}
