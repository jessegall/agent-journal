<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Scripting\ComparisonSignature;
use App\Engine\Scripting\Contracts\ScriptComparison;
use Override;

/**
 * A test comparison that shares its first word with STARTS WITH.
 */
final readonly class StartsWithout implements ScriptComparison
{
    #[Override]
    public static function words(): array
    {
        return [
            'STARTS',
            'WITHOUT',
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
        return ! str_starts_with((string) $left, (string) $right);
    }

    #[Override]
    public function help(): string
    {
        return 'The text does not begin with this.';
    }
}
