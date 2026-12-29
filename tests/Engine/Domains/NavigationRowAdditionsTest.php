<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\NavigationRow;
use App\Engine\Domains\NavigationRowAdditions;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NavigationRowAdditions::class)]
final class NavigationRowAdditionsTest extends EngineTestCase
{
    public function test_rows_above_rows_under_and_numbers_behind_are_added_by_the_place_of_each_row(): void
    {
        $shelves = [self::row('Coats', count: 2), self::row('Hats')];

        $loans = new NavigationRowAdditions(above: [self::row('Late')], under: [1 => [self::row('Ann')]], counts: [0 => 3]);
        $more = new NavigationRowAdditions(under: [1 => [self::row('Ben')]], counts: [0 => 1]);

        $added = $loans->and($more)->appliedTo($shelves);

        $this->assertSame(['Late', 'Coats', 'Hats'], array_column($added, 'label'));
        $this->assertSame(6, $added[1]->count->get());
        $this->assertTrue($added[2]->count->isEmpty());
        $this->assertSame(['Ann', 'Ben'], array_column($added[2]->rows, 'label'));
    }

    private static function row(string $label, int $count = 0): NavigationRow
    {
        return $count === 0
            ? new NavigationRow($label, Icon::Tag, 'shelves.show')
            : new NavigationRow($label, Icon::Tag, 'shelves.show', count: new Some($count));
    }
}
