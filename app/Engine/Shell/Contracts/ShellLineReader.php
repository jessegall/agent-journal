<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Parsing;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads a shell line into its segments: it lexes the line, parses the tokens and lists the segments of the tree.
 */
#[Bind(Parsing\ShellLineReader::class)]
interface ShellLineReader
{
    /**
     * The line read into its segments, or with no segment and the reason when it could not be read whole.
     */
    public function read(string $line, ShellDialect $dialect): ShellLine;

    /**
     * Whether the line is one command and nothing more: no second one behind an operator, a pipe or on its own line.
     */
    public function isSingleCommand(string $line): bool;
}
