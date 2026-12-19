<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;

/**
 * Rewrites a shell line so each segment that runs a program starts with the segment wrapper and its id, leaving the
 * rest of the line as the agent wrote it.
 */
interface LineWrapper
{
    /**
     * The line rewritten with every segment that runs a program inside the wrapper; a line that is not complete is
     * left as it is.
     */
    public function wrap(ShellLine $line): WrappedLine;
}
