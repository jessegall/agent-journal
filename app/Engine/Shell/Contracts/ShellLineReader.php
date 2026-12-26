<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\ShellDialect;

/**
 * Reads a shell line into its segments, with what each of them does.
 */
interface ShellLineReader
{
    /**
     * The line read into its segments; none when it could not be read whole.
     */
    public function read(string $line, ShellDialect $dialect = ShellDialect::Bash): ShellLine;
}
