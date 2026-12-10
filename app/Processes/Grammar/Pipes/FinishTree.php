<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Dtos\ShellTree;
use App\Processes\Grammar\Lines\ReadSource;

/**
 * Turns the draft into the finished ShellTree, rooted at the whole line's sequence.
 *
 * @deprecated
 */
final readonly class FinishTree implements Pipe
{
    public function handle(ReadSource $read): ShellTree
    {
        return $read->tree();
    }
}
