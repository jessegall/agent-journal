<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Attribute;

/**
 * Marks a step that reads every file of the codebase, with the reason it cannot name the words or the tree test of what
 * it looks for.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class AllowsEveryFile
{
    public function __construct(
        public string $reason,
    ) {}
}
