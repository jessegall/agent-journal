<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A control operator of the shell, by the characters it is written with.
 */
enum Operator: string
{
    use ComparesSelf;
    case CaseBreak = ';;';
    case AndIf = '&&';
    case OrIf = '||';
    case PipeWithErrors = '|&';
    case Semicolon = ';';
    case Ampersand = '&';
    case Pipe = '|';
    case OpenParenthesis = '(';
    case CloseParenthesis = ')';
    case Newline = "\n";

    /**
     * The join this operator puts between the command before it and the one after it.
     */
    public function join(): Join
    {
        return match ($this) {
            self::AndIf => Join::And,
            self::OrIf => Join::Or,
            self::Pipe => Join::Pipe,
            self::PipeWithErrors => Join::PipeWithErrors,
            self::Ampersand => Join::Background,
            self::Semicolon,
            self::Newline,
            self::CaseBreak,
            self::OpenParenthesis,
            self::CloseParenthesis => Join::Sequence,
        };
    }
}
