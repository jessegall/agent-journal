<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Support\Syntax\TokenCursor;
use App\Deprecated\Bus\Contracts\Pipable;

/**
 * A reader of one kind of command: a pipe or pipeline the command pipeline picks when the command at the cursor is of
 * its kind. It takes an UnparsedCommand and hands on the NodeRead of the command it read.
 *
 * @deprecated
 */
interface CommandReader extends Pipable
{
    /**
     * Whether the command at the cursor is of this reader's kind.
     *
     * @throws ShellGrammarStopped
     */
    public static function reads(TokenCursor $cursor): bool;
}
