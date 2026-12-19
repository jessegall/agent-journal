<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use Domain\Scripts\Contracts\ScriptComparison;
use Domain\Scripts\Language\ComparisonSignature;
use Override;

/**
 * The comparison >=.
 */
final readonly class AtLeastComparison implements ScriptComparison
{
    #[Override]
    public static function words(): array
    {
        return ['>='];
    }

    #[Override]
    public function operands(): ComparisonSignature
    {
        return ComparisonSignature::ofNumbers();
    }

    #[Override]
    public function holds(mixed $left, mixed $right): bool
    {
        return $left >= $right;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.at_least_comparison.help');
    }
}
