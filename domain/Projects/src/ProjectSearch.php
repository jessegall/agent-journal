<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the project records whose name holds the words.
 *
 * @extends RecordSearch<Project>
 */
final readonly class ProjectSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Project::query()->containingWords($words);
    }

    /**
     * @param  Project  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'projects.show', "#{$record->number} {$record->name}");
    }
}
