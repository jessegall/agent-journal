<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingRecordFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what waits until a user answers it, from every domain that has such records, whether a chat shows them or not.
 */
#[Scoped]
#[Bind(Records\WaitingRecordReader::class)]
interface WaitingRecordReader
{
    /**
     * The waiting records that fit the filters, the one that waits longest first; none for an agent, as a user answers.
     *
     * @param  WaitingRecordFilters  $filters
     * @return list<WaitingRecord>
     */
    public function findMany(WaitingRecordFilters $filters): array;

    /**
     * Those of the records that wait, whoever may answer them. A record of a model without a source does not wait.
     *
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    public function waitingAmong(array $records): array;

    /**
     * Whether the record waits, whoever may answer it.
     */
    public function isWaiting(RecordReference $record): bool;

    /**
     * The event groups after which other records wait, for a page that shows them live.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array;
}
