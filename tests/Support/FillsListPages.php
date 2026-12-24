<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Fills the page of a list with as many records as it holds, each like one a command made.
 */
trait FillsListPages
{
    /**
     * Adds records like the one with the id, each with an id and the next number of its own.
     *
     * @param  class-string<RootModel>  $type
     * @param  string  $id
     * @param  int  $count
     * @param  list<string>  $ownIds  the other columns that hold an id no two records share
     */
    #[WritesRecords('a page of records, which the commands make one by one in more time than a test has')]
    private function addRecordsLike(string $type, string $id, int $count, array $ownIds = []): void
    {
        $columns = (array) $type::query()->toBase()->where('id', $id)->sole();
        $number = new Expression("nextval('{$type::query()->getModel()->getTable()}_number_seq')");
        $idColumns = ['id', ...$ownIds];
        $copies = [];

        foreach (range(1, $count) as $unused) {
            $ids = array_map(static fn (): string => (string) Str::ulid(), $idColumns);

            $copies[] = [...$columns, ...array_combine($idColumns, $ids), 'number' => $number];
        }

        $type::query()->toBase()->insert($copies);
    }
}
