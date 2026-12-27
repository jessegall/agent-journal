<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Fills a list for a test with copies of one record.
 */
trait CopiesRecords
{
    /**
     * Copies the record of the table so many times, each with an id and a number of its own; gives their ids.
     *
     * @param  string  $table
     * @param  string  $id
     * @param  int  $count
     * @param  list<string>  $idColumns  the columns that hold another id in each copy
     * @return list<string>
     */
    #[WritesRecords('more records than a test has time to make one by one')]
    protected function copyRecord(string $table, string $id, int $count, array $idColumns = []): array
    {
        $record = (array) DB::table($table)->where('id', $id)->first();
        $lastNumber = isset($record['number']) ? (int) DB::table($table)->max('number') : 0;
        $copies = [];

        for ($at = 0; $at < $count; $at++) {
            $copy = [...$record, 'id' => strtolower((string) Str::ulid())];

            if (isset($record['number'])) {
                $copy['number'] = $lastNumber + $at + 1;
            }

            foreach ($idColumns as $column) {
                $copy[$column] = strtolower((string) Str::ulid());
            }

            $copies[] = $copy;
        }

        DB::table($table)->insert($copies);

        return array_column($copies, 'id');
    }
}
