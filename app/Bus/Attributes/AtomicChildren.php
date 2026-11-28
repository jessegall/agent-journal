<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use Attribute;

/**
 * A handler whose yielded child commands must succeed or fail with its own writes, so it may yield a child whose
 * reply it does not use; any other child that answers nothing it needs goes after the commit.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AtomicChildren
{
    public function __construct(public string $reason) {}
}
