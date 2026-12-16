<?php

declare(strict_types=1);

namespace App\Engine\Testing\Attributes;

use Attribute;

/**
 * Marks a test support method that writes rows directly, because the state it needs is one no command can make, such as a
 * value stored by an older version; the reason says which.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class WritesRecords
{
    public function __construct(public string $reason) {}
}
