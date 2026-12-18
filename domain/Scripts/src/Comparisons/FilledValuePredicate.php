<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptPredicate;
use Override;

/**
 * The question IS NOT EMPTY.
 */
final readonly class FilledValuePredicate implements ScriptPredicate
{
    #[Override]
    public static function words(): array
    {
        return [
            'IS',
            'NOT',
            'EMPTY',
        ];
    }

    #[Override]
    public function types(): array
    {
        return [];
    }

    #[Override]
    public function holds(mixed $value): bool
    {
        return $value !== null && Option::fromValue($value)->isDefined() && $value !== [];
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.filled_value_predicate.help');
    }
}
