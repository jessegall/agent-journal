<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Records\RecordReference;
use App\Http\Data\ListBadgeData;

/**
 * Gives badges to records on their lines in lists, read for many records at once.
 */
interface RecordBadgeSource
{
    /**
     * The badges of those records that have any, by the record written type:id.
     *
     * @param  string  $type  the record type all the records have
     * @param  list<string>  $recordIds
     * @return array<string, list<ListBadgeData>>  by the id of the record
     */
    public function badgesOf(string $type, array $recordIds): array;

    /**
     * The events after which the badges of records of that type may differ; none for a type it gives none.
     *
     * @param  string  $type
     * @return list<class-string>
     */
    public function reloadSignals(string $type): array;
}
