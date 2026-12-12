<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Rules\Models\Rule;
use Override;

/**
 * Finds the rule records whose text holds the words.
 */
final readonly class RuleSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Rule::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a rule.
     */
    private static function hitOf(Rule $rule): SearchHit
    {
        return SearchHit::of($rule, 'rules.show', "#{$rule->number} {$rule->text}")->withLine($rule->status->value);
    }
}
