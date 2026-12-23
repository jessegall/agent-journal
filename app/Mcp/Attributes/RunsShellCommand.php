<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Marks a tool that runs a shell command and requires the profile's shell permission.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RunsShellCommand {}
