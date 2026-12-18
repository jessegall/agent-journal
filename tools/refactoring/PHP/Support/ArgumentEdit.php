<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Arg;

/**
 * An argument of a call, in its file, and what it turns into.
 */
final readonly class ArgumentEdit
{
    public function __construct(
        public TreeFile $file,
        public Arg $argument,
        public ArgumentChange $change,
    ) {}
}
