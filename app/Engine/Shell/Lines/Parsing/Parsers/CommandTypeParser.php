<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Parsers;

use App\Engine\Shell\Lines\Parsing\Nodes\Node;
use App\Engine\Shell\Lines\Parsing\ParseCursor;

/**
 * Parses one type of command, recognised by the token it starts with.
 */
interface CommandTypeParser
{
    /**
     * Whether a command of this type starts at the cursor.
     */
    public function starts(ParseCursor $cursor): bool;

    /**
     * Parses the command at the cursor.
     */
    public function parse(ParseCursor $cursor): Node;
}
