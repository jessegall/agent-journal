<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Rules\Models\Rule;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the rule records whose text holds the words.
 *
 * @extends RecordSearch<Rule>
 */
final readonly class RuleSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Rule::query()->containingWords($words);
    }

    /**
     * @param  Rule  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'rules.show', "#{$record->number} {$record->text}")->withLine($record->status->value);
    }
}
