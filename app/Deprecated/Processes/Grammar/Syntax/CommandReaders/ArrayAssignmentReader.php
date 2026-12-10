<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax\CommandReaders;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;
use App\Deprecated\Processes\Grammar\Syntax\CommandReaders\UnsupportedCommandReader;

/**
 * name=( ... ): an array assignment is not supported.
 *
 * @deprecated
 */
final readonly class ArrayAssignmentReader extends UnsupportedCommandReader
{
    public static function reads(TokenCursor $cursor): bool
    {
        return $cursor->is(TokenType::Word)
            && $cursor->isNext(1, TokenType::OpenParenthesis)
            && $cursor->word(AgentText::of('core.shell.word_missing'))->isArrayName();
    }

    protected function reason(): AgentText
    {
        return AgentText::of('core.shell.array_assignment_unsupported');
    }
}
