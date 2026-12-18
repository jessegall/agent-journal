<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Scalar\String_;

/**
 * A blank string literal and the place it stands in.
 */
final readonly class BlankString
{
    public function __construct(
        public String_ $literal,
        public BlankStringPosition $position,
    ) {}
}
