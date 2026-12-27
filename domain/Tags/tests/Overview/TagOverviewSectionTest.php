<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Overview;

use Domain\Tags\Overview\TagOverviewSection;
use Domain\Tags\Tests\Support\CountsQueries;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TagOverviewSection::class)]
final class TagOverviewSectionTest extends EngineTestCase
{
    use CountsQueries;
    use SeedsTags;

    public function test_the_ten_most_used_tags_stand_in_one_line_and_the_others_are_counted(): void
    {
        $user = $this->actor();
        $section = $this->app->make(TagOverviewSection::class);

        $this->assertSame([], $section->linesFor($user));

        $bookmarks = [$this->bookmarkReference(title: 'One'), $this->bookmarkReference(title: 'Two')];

        foreach (range(1, 12) as $number) {
            $this->tag('subject '.chr(96 + $number), $bookmarks[$number % 2]);
        }

        $this->tag('stock', ...$bookmarks);

        $names = array_map(static fn (int $number): string => 'subject '.chr(96 + $number).' 1', range(1, 9));

        $this->assertSame(
            [
                __('tags.overview.line', ['tags' => implode(', ', ['stock 2', ...$names])]),
                trans_choice('tags.overview.left_out', 3),
            ],
            $section->linesFor($user),
        );

        $this->assertSame(2, $this->queryCountOf(static fn () => $section->linesFor($user)));
    }
}
