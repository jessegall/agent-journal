<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Marks a tool every agent keeps, whichever others it may use: without it an agent could not answer or wait.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AlwaysAvailable {}
