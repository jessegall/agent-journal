<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Dtos\RecordSummary;
use App\Deprecated\Records\Exceptions\RecordUnavailable;

/**
 * Reads the summaries of one record type for the current actor: one record's, refused alike when it is missing or
 * unreadable, and those of a batch in one read.
 *
 * @deprecated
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
     * The summary of each record the actor may read, in one read; one it may not read has none.
     *
     * @param  string|list<string>  ...$ids
     * @return list<RecordSummary>
     */
    public function visibleSummaries(array|string ...$ids): array;
}
