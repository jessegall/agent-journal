<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Rules\Models\Rule;
use PhpOption\Some;

/**
 * Finds the rule records whose text holds the words.
 */
final readonly class RuleSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $ruleRecords = Rule::query()->matching($words)->limit($limit)->get();

        return array_values($ruleRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a rule.
     */
    private static function hitOf(Rule $rule): SearchHit
    {
        return new SearchHit(RecordReference::of($rule), "#{$rule->number} {$rule->text}", Some::create($rule->status->value));
    }
}
