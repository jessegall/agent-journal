<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Lines;

use App\Deprecated\Processes\Enums\ShellDialect;

/**
 * The input of a shell analysis: the line as the agent wrote it, in its dialect.
 *
 * @deprecated
 */
final readonly class ShellLine
{
    public function __construct(public string $line, public ShellDialect $dialect) {}
}
