<?php

declare(strict_types=1);

namespace Domain\Scripts\Comparisons;

use App\Engine\Scripting\Contracts\ScriptPredicate;
use Override;

/**
 * The question IS EMPTY.
 */
final readonly class EmptyValuePredicate implements ScriptPredicate
{
    #[Override]
    public static function words(): array
    {
        return [
            'IS',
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
        return $value === null || $value === '' || $value === [];
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.comparisons.empty_value_predicate.help');
    }
}
