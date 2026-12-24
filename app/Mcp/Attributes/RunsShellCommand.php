<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Marks a tool that runs a shell command, so it is only for an agent that may use the shell.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RunsShellCommand {}
