<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestRowWrites;

use App\Engine\Testing\Attributes\WritesRows;
use Illuminate\Support\Facades\DB;

final class ShelfTest
{
    public function test_it_lists(): void
    {
        DB::table('shelves')
            ->insert(['label' => 'Books']);
    }

    #[WritesRows('a label from an older version, which no command writes any more')]
    private function oldShelf(): void
    {
        DB::table('shelves')->insert(['label' => 'Old']);
    }
}
