<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Searching\Logs;

use App\Http\Navigation\Enums\Icon;
use App\Search\Dtos\RefreshCandidates;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use App\Support\SearchSource;
use Tests\Fixtures\Search\ClosedSearchAccess;

/**
 * A fixture domain whose log lines only an agent with logs_read may search, labelled Tasks like the Tasks domain.
 */
final class LogsDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain whose log lines can be searched by agents only.';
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
                'line',
                'Tasks',
                Icon::Reminder,
                ClosedSearchAccess::class,
                fn (SearchQuery|RefreshCandidates $query): SearchBatch => SearchBatch::exhausted('1', []),
            ),
        ];
    }
}
