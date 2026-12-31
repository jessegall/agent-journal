<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\ListFactsData;

/**
 * Gives the facts of records on their lines in another domain's page, read for many records at once.
 */
interface RecordFactsSource
{
    /**
     * The facts of those records that are there, by their id; none for a type it does not know.
     *
     * @param  string  $type  the record type all the records have
     * @param  list<string>  $recordIds
     * @return array<string, ListFactsData>
     */
    public function factsOf(string $type, array $recordIds): array;
}
