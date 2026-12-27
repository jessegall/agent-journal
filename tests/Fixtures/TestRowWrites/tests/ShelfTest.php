<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestRowWrites;

use Tests\Support\Attributes\WritesRecords;
use Illuminate\Support\Facades\DB;

final class ShelfTest
{
    public function test_it_lists(): void
    {
        DB::table('shelves')
            ->insert(['label' => 'Books']);
    }

    public function test_it_renames(): void
    {
        DB::table('shelves')->where('id', 1)->update(['label' => 'Maps']);

        Shelf::query()
            ->whereKey(1)
            ->update(['label' => 'Maps']);

        Shelf::query()->sole()->delete();

        $this->shelf()->update(['label' => 'Maps']);

        Shelf::query()->where('label', 'Maps')->count();
    }

    #[WritesRecords('a label from an older version, which no command writes any more')]
    private function oldShelf(): void
    {
        DB::table('shelves')->insert(['label' => 'Old']);
    }
}
