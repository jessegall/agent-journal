<?php

declare(strict_types=1);

namespace App\Records\Contracts;

use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Dtos\RecordSummary;
use App\Records\Exceptions\RecordUnavailable;

/**
 * Reads the summaries of one record type for the current actor: one record's, refused alike when it is missing or
 * unreadable, and those of a batch in one read.
 */
interface SummaryProvider
{
    /**
     * The icon a record of this type shows with wherever its summary is drawn.
     */
    public function icon(): Icon;

    /**
     * The summary of the record, when the actor may read it.
     *
     * @throws RecordUnavailable
     */
    public function requireReadable(string $id): RecordSummary;

    /**
     * The project the record belongs to, or Global.
     *
     * @throws RecordUnavailable
     */
    public function ownerOf(string $id): ProjectOwner;

    /**
     * The summary of each record the actor may read, in one read; one it may not read has none.
     *
     * @param  list<string>  $ids
     * @return list<RecordSummary>
     */
    public function visibleSummaries(array $ids): array;
}
