<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Searching\Tasks;

use App\Engine\Domains\DependencyDeclaration;
use App\Http\Navigation\Enums\Icon;
use App\Deprecated\Search\Dtos\RefreshCandidateQuery;
use App\Deprecated\Search\Dtos\SearchBatch;
use App\Deprecated\Search\Dtos\SearchQuery;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Support\SearchSource;
use Tests\Fixtures\Search\OpenSearchAccess;

/**
 * A fixture domain that offers its tasks to search as tasks.task.
 */
final class TasksDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain whose tasks can be searched.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function searchSources(): array
    {
        return [
            SearchSource::make(
                'task',
                'Tasks',
                Icon::Tasks,
                OpenSearchAccess::class,
                fn (SearchQuery|RefreshCandidateQuery $query): SearchBatch => SearchBatch::exhausted('1', []),
            ),
        ];
    }
}
