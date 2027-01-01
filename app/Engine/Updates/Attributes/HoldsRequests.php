<?php

declare(strict_types=1);

namespace App\Engine\Updates\Attributes;

use Attribute;

/**
 * Marks a migration that the pages have to wait for while it runs, with why. It makes that a choice and no accident.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HoldsRequests
{
    public function __construct(
        public string $why,
    ) {}
}
