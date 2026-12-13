<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Plans\Models\Plan;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the plan records whose title holds the words.
 *
 * @extends RecordSearch<Plan>
 */
final readonly class PlanSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Plan::query()->containingWords($words);
    }

    /**
     * @param  Plan  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'plans.show', "#{$record->number} {$record->title}")->withLine($record->status->value);
    }
}
