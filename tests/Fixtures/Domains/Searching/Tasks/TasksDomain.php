<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Searching\Tasks;

use App\Http\Navigation\Enums\Icon;
use App\Search\Dtos\RefreshCandidates;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use App\Support\SearchSource;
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

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }

    public function searchSources(): array
    {
        return [
            SearchSource::make(
                'task',
                'Tasks',
                Icon::Tasks,
                OpenSearchAccess::class,
                fn (SearchQuery|RefreshCandidates $query): SearchBatch => SearchBatch::exhausted('1', []),
            ),
        ];
    }
}
