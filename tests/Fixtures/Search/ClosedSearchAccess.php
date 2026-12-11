<?php

declare(strict_types=1);

namespace Tests\Fixtures\Search;

use App\Deprecated\Search\Contracts\SearchAccess;
use App\Deprecated\Search\Data\OpenAction;
use App\Deprecated\Search\Data\RecordLocation;
use App\Deprecated\Search\Dtos\AdmittedConstraint;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Support\Reads\Data\ReadRequest;

/**
 * A search policy that asks agents for logs_read and opens its records only for agents.
 */
final class ClosedSearchAccess implements SearchAccess
{
    public function agentRead(): ReadRequest
    {
        return ReadRequest::forDiscovery('logs_read');
    }

    public function constraints(SearchReader $reader): AdmittedConstraint
    {
        return AdmittedConstraint::unrestricted();
    }

    public function admitsOpen(SearchReader $reader, string $recordId): bool
    {
        return $reader->actor->isAgent();
    }

    public function openAction(string $recordId, RecordLocation|null $location = null): OpenAction
    {
        return new OpenAction('logs_read', ['line_id' => $recordId]);
    }

    public function pagePath(RecordLocation|null $location = null): string
    {
        return '';
    }
}
