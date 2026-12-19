<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use Domain\Scripts\Contracts\ScriptComparison;
use Domain\Scripts\Language\ComparisonSignature;
use Override;

/**
 * The comparison CONTAINS.
 */
final readonly class ContainmentComparison implements ScriptComparison
{
    #[Override]
    public static function words(): array
    {
        return ['CONTAINS'];
    }

    #[Override]
    public function operands(): ComparisonSignature
    {
        return ComparisonSignature::ofTextOrListAndValue();
    }

    #[Override]
    public function holds(mixed $left, mixed $right): bool
    {
        if (is_array($left)) {
            return in_array($right, $left, true);
        }

        return str_contains((string) $left, (string) $right);
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.containment_comparison.help');
    }
}
