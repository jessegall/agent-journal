<?php

declare(strict_types=1);

namespace Tests\Machinery\Http;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Responses\ScrolledList;
use Closure;
use Inertia\ScrollMetadata;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A scrolled list wraps its reader's items field, takes its metadata from the reader's pagesAround, matches items on
 * the identity it is given, and a delayed list makes its reader only when Inertia reads the value.
 */
#[TestsMachinery(ScrolledList::class)]
final class ScrolledListTest extends TestCase
{
    public function test_a_selected_list_wraps_the_readers_items_and_metadata(): void
    {
        $prop = ScrolledList::selected($this->reader());

        $this->assertSame(['lines' => ['Milk', 'Bread'], 'next' => 'Bread'], $prop());
        $this->assertSame(['lines'], $prop->configureMergeIntent()->appendsAtPaths());
        $this->assertSame(
            ['pageName' => 'linesAfter', 'previousPage' => null, 'nextPage' => 'Bread', 'currentPage' => 1],
            $prop->metadata(),
        );
        $this->assertSame([], $prop->matchesOn());
    }

    public function test_an_identity_matches_items_on_that_field_of_each_item(): void
    {
        $prop = ScrolledList::selected($this->reader(), 'id');

        $this->assertSame(['lines.id'], $prop->matchesOn());
    }

    public function test_a_delayed_list_makes_its_reader_only_when_its_value_is_read(): void
    {
        $made = 0;
        $reader = $this->reader();
        $within = function (Closure $operation) use (&$made, $reader): mixed {
            $made++;

            return $operation($reader);
        };

        $prop = ScrolledList::delayed($reader::class, $within, 'id');

        $this->assertSame(0, $made);
        $this->assertSame(['Milk', 'Bread'], $prop()['lines']);
        $this->assertSame('Bread', $prop->metadata()['nextPage']);
        $this->assertSame(['lines.id'], $prop->matchesOn());
    }

    /**
     * @return ScrollPageResolver<array{lines: list<string>, next: string}>
     */
    private function reader(): ScrollPageResolver
    {
        return new class implements ScrollPageResolver
        {
            public function resolve(): array
            {
                return ['lines' => ['Milk', 'Bread'], 'next' => 'Bread'];
            }

            public static function itemsField(): string
            {
                return 'lines';
            }

            public function pagesAround(mixed $page): ScrollMetadata
            {
                return new ScrollMetadata('linesAfter', null, $page['next'], 1);
            }
        };
    }
}
