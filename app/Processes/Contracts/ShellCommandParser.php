<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Processes\Dtos\ShellCommand;
use App\Processes\Enums\ShellDialect;

/**
 * Reads a shell line into its parsed segments and facts; the Processes domain supplies the parser.
 *
 * @deprecated
 */
interface ShellCommandParser
{
    /**
     * The shell line, read in the dialect, as the commands it holds.
     */
    public function parse(string $line, ShellDialect $dialect): ShellCommand;
}
