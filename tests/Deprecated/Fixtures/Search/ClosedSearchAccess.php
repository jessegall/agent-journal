<?php

declare(strict_types=1);

namespace Tests\Fixtures\Search;

use App\Search\Contracts\SearchAccess;
use App\Search\Data\OpenAction;
use App\Search\Data\RecordLocation;
use App\Search\Dtos\AdmittedConstraint;
use App\Search\Dtos\SearchReader;
use App\Support\Reads\Data\ReadRequest;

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
