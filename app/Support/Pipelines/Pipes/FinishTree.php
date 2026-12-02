<?php

declare(strict_types=1);

namespace App\Support\Pipelines\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Data\ShellTree;
use App\Processes\Grammar\Lines\ReadSource;

/**
 * Turns the draft into the finished ShellTree, rooted at the whole line's sequence.
 */
final readonly class FinishTree implements Pipe
{
    public function handle(ReadSource $read): ShellTree
    {
        return $read->tree();
    }
}
