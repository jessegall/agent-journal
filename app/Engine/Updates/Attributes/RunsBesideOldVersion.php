<?php

declare(strict_types=1);

namespace App\Engine\Updates\Attributes;

use Attribute;

/**
 * Marks a migration that the installed version can go on beside, with why. For one whose steps do not show it, such as a
 * new function or a changed default.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RunsBesideOldVersion
{
    public function __construct(
        public string $why,
    ) {}
}
