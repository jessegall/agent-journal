<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use Domain\Scripts\Contracts\ScriptComparison;
use Domain\Scripts\Language\ComparisonSignature;
use Override;

/**
 * The comparison IS NOT.
 */
final readonly class InequalityComparison implements ScriptComparison
{
    #[Override]
    public static function words(): array
    {
        return ['IS', 'NOT'];
    }

    #[Override]
    public function operands(): ComparisonSignature
    {
        return ComparisonSignature::ofAny();
    }

    #[Override]
    public function holds(mixed $left, mixed $right): bool
    {
        return $left !== $right;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.inequality_comparison.help');
    }
}
