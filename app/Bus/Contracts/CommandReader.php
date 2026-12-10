<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Processes\Exceptions\ShellGrammarStopped;
use App\Support\Syntax\TokenCursor;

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
