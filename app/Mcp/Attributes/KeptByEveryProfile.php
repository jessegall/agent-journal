<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * Marks a tool that remains available under every profile's allowlist.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class KeptByEveryProfile {}
