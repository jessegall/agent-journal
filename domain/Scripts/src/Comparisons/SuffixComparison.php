<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use App\Engine\Scripting\ComparisonSignature;
use App\Engine\Scripting\Contracts\ScriptComparison;
use Override;

/**
 * The comparison ENDS WITH.
 */
final readonly class SuffixComparison implements ScriptComparison
{
    #[Override]
    public static function words(): array
    {
        return [
            'ENDS',
            'WITH',
        ];
    }

    #[Override]
    public function operands(): ComparisonSignature
    {
        return ComparisonSignature::ofTexts();
    }

    #[Override]
    public function holds(mixed $left, mixed $right): bool
    {
        return str_ends_with((string) $left, (string) $right);
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.suffix_comparison.help');
    }
}
