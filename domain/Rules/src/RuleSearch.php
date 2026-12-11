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
        $ruleRecords = Rule::query()->containingWords($words)->limit($limit)->get();

        return array_values($ruleRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a rule.
     */
    private static function hitOf(Rule $rule): SearchHit
    {
        $address = route('rules.show', $rule->id);
        $record = RecordReference::of($rule);
        $statusLine = Some::create($rule->status->value);

        return new SearchHit(
            $record,
            "#{$rule->number} {$rule->text}",
            $statusLine,
            $address,
        );
    }
}
