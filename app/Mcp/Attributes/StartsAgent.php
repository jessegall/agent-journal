<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Marks a tool that starts a child agent of the journal.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class StartsAgent {}
