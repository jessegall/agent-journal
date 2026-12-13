<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use App\Engine\Scripting\ComparisonSignature;
use App\Engine\Scripting\Contracts\ScriptComparison;
use Override;

/**
 * The comparison IS ONE OF.
 */
final readonly class MembershipComparison implements ScriptComparison
{
    #[Override]
    public static function words(): array
    {
        return [
            'IS',
            'ONE',
            'OF',
        ];
    }

    #[Override]
    public function operands(): ComparisonSignature
    {
        return ComparisonSignature::ofValueAndList();
    }

    #[Override]
    public function holds(mixed $left, mixed $right): bool
    {
        return is_array($right) && in_array($left, $right, true);
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.membership_comparison.help');
    }
}
