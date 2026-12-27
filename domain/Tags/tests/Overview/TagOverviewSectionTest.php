<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Overview;

use Domain\Tags\Overview\TagOverviewSection;
use Domain\Tags\Tests\Support\CountsQueries;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TagOverviewSection::class)]
final class TagOverviewSectionTest extends EngineTestCase
{
    use CountsQueries;
    use SeedsTags;

    public function test_the_ten_most_used_tags_stand_in_one_line_which_costs_one_query(): void
    {
        $user = $this->actor();
        $section = $this->app->make(TagOverviewSection::class);

        $this->assertSame([], $section->linesFor($user));

        $bookmarks = [$this->bookmarkReference(title: 'One'), $this->bookmarkReference(title: 'Two')];

        foreach (range(1, 12) as $number) {
            $this->tag('subject '.chr(96 + $number), $bookmarks[$number % 2]);
        }

        $this->tag('stock', ...$bookmarks);

        [$line] = $section->linesFor($user);

        $names = array_map(static fn (int $number): string => 'subject '.chr(96 + $number).' 1', range(1, 9));

        $this->assertSame(
            [__('tags.overview.line', ['tags' => implode(', ', ['stock 2', ...$names])])],
            [$line],
        );

        $this->assertSame(1, $this->queryCountOf(static fn () => $section->linesFor($user)));
    }
}
