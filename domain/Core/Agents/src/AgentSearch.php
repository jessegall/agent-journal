<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the agent records whose name holds the words.
 *
 * @extends RecordSearch<Agent>
 */
final readonly class AgentSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Agent::query()->containingWords($words);
    }

    /**
     * @param  Agent  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'agents.show', "#{$record->number} {$record->name}");
    }
}
