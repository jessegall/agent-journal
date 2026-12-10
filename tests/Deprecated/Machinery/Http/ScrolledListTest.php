<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Http;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\DelayedResolver;
use App\Deprecated\Http\Responses\ScrolledList;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverContextStack;
use Inertia\ScrollMetadata;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A scrolled list wraps its reader's items field, takes its metadata from the reader's pagesAround, matches items on
 * the identity it is given, and a delayed list makes its reader only when Inertia reads the value.
 */
#[TestsMachinery(ScrolledList::class)]
final class ScrolledListTest extends TestCase
{
    public function test_a_selected_list_wraps_the_readers_items_and_metadata(): void
    {
        $scroll = ScrolledList::selected($this->reader());

        $this->assertSame(['lines' => ['Milk', 'Bread'], 'next' => 'Bread'], $scroll());
        $this->assertSame(['lines'], $scroll->configureMergeIntent()->appendsAtPaths());
        $this->assertSame(
            ['pageName' => 'linesAfter', 'previousPage' => null, 'nextPage' => 'Bread', 'currentPage' => 1],
            $scroll->metadata(),
        );
        $this->assertSame([], $scroll->matchesOn());
    }

    public function test_an_identity_matches_items_on_that_field_of_each_item(): void
    {
        $scroll = ScrolledList::selected($this->reader(), 'id');

        $this->assertSame(['lines.id'], $scroll->matchesOn());
    }

    public function test_a_delayed_list_makes_its_reader_only_when_its_value_is_read(): void
    {
        $made = 0;
        $reader = $this->reader();
        $delayed = new DelayedResolver(
            fn (): ResolverContext => ResolverContext::of([]),
            function () use (&$made, $reader): ScrollPageResolver {
                $made++;

                return $reader;
            },
            $this->app->make(ResolverContextStack::class),
        );

        $scroll = ScrolledList::delayed($reader::class, $delayed, 'id');

        $this->assertSame(0, $made);
        $this->assertSame(['Milk', 'Bread'], $scroll()['lines']);
        $this->assertSame('Bread', $scroll->metadata()['nextPage']);
        $this->assertSame(['lines.id'], $scroll->matchesOn());
        $this->assertSame(1, $made);
    }

    /**
     * @return ScrollPageResolver<array{lines: list<string>, next: string}>
     */
    private function reader(): ScrollPageResolver
    {
        return new class implements ScrollPageResolver
        {
            /**
             * @return array{lines: list<string>, next: string}
             */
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
