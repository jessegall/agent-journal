<?php

declare(strict_types=1);

namespace App\Deprecated\Search;

use App\Deprecated\Search\Contracts\SearchAccess;
use App\Deprecated\Search\Data\OpenAction;
use App\Deprecated\Search\Data\RecordLocation;
use App\Deprecated\Search\Dtos\AdmittedConstraint;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Support\Reads\Data\ReadRequest;

/**
 * The access of a searchable read through one read tool by id, such as plans_read with plan_id: an agent holding the
 * read for a record may search those records, and every signed-in user may search them all. The open action is that
 * read tool, checked again before it is shown and when it opens.
 *
 * @deprecated
 */
abstract readonly class ReadToolSearchAccess implements SearchAccess
{
    /**
     * The read tool that opens a record, such as plans_read.
     */
    abstract protected function readName(): string;

    /**
     * The argument that read takes the record's id in, such as plan_id.
     */
    abstract protected function idArgument(): string;

    public function agentRead(): ReadRequest
    {
        return ReadRequest::forDiscovery($this->readName());
    }

    /**
     * Every record, view, field and passage: nothing is restricted yet.
     */
    public function constraints(SearchReader $reader): AdmittedConstraint
    {
        return AdmittedConstraint::unrestricted();
    }

    public function admitsOpen(SearchReader $reader, string $recordId): bool
    {
        return true;
    }

    public function openAction(string $recordId, RecordLocation|null $location = null): OpenAction
    {
        return new OpenAction($this->readName(), [$this->idArgument() => $recordId]);
    }

    public function pagePath(RecordLocation|null $location = null): string
    {
        return '';
    }
}
