<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Contracts;

use App\Deprecated\Search\Data\OpenAction;
use App\Deprecated\Search\Data\RecordLocation;
use App\Deprecated\Search\Dtos\AdmittedConstraint;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Support\Reads\Data\ReadRequest;

/**
 * Who may search one source and what they may see of it: the read an agent needs, whether a signed-in user may
 * search it, and the record ids, views, fields and passages the reader's grant admits.
 *
 * @deprecated
 */
interface SearchAccess
{
    /**
     * The read an agent's grant must allow for the source to be eligible, such as tasks_read.
     */
    public function agentRead(): ReadRequest;

    /**
     * What the reader's grant admits, compiled once for a batch from the real principal.
     */
    public function constraints(SearchReader $reader): AdmittedConstraint;

    /**
     * Whether the reader may run the open action of this record now: the same argument-specific decision the
     * owner's read makes, asked before a hit is emitted and again when it is opened.
     */
    public function admitsOpen(SearchReader $reader, string $recordId): bool;

    /**
     * The read that opens this record, or the excerpt at this location, such as tasks_read with its task_id.
     */
    public function openAction(string $recordId, RecordLocation|null $location = null): OpenAction;

    /**
     * The path after the record's own address that opens its page at this location, such as /logs/<line>; '' for
     * the record itself.
     */
    public function pagePath(RecordLocation|null $location = null): string;
}
