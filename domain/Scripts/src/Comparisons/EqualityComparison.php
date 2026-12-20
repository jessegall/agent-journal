<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Contracts\ScriptComparison;
use Domain\Scripts\Language\ComparisonSignature;
use Override;

/**
 * The comparison IS.
 */
#[Condition('IS')]
final readonly class EqualityComparison implements ScriptComparison
{
    #[Override]
    public function operands(): ComparisonSignature
    {
        return ComparisonSignature::ofAny();
    }

    #[Override]
    public function holds(mixed $left, mixed $right): bool
    {
        return $left === $right;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.equality_comparison.help');
    }
}
