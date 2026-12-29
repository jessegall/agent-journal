<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\PartFiller;
use Domain\Artifacts\Still\ScreenNotShown;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PartFiller::class)]
final class PartFillerTest extends EngineTestCase
{
    use WritesScreens;

    public function test_a_part_is_put_in_with_its_class_and_values(): void
    {
        $screen = $this->written(
            '<journal-part src="side" class="at-tasks" count="3"></journal-part>',
            parts: ['side' => '<nav class="side" title="{{ count }}">{{ count }} open, {{ none }}</nav>'],
        );

        $this->assertSame(
            $this->file('<nav class="side at-tasks" title="{{ count }}">3 open, {{ none }}</nav>'),
            $screen->html,
        );
    }

    public function test_a_part_in_itself_stops_five_deep(): void
    {
        $screen = $this->written(
            '<journal-part src="a"></journal-part>',
            parts: ['a' => '<div><journal-part src="a"></journal-part></div>'],
        );

        $this->assertSame($this->file(str_repeat('<div>', 5).str_repeat('</div>', 5)), $screen->html);
        $this->assertSame([['part_depth', 'a']], $this->leftOut($screen));
    }

    public function test_a_sixth_part_inside_five_is_left_out(): void
    {
        $parts = [];

        foreach (range(1, 6) as $at) {
            $parts['p'.$at] = '<b>'.$at.'<journal-part src="p'.($at + 1).'"></journal-part></b>';
        }

        $screen = $this->written('<journal-part src="p1"></journal-part>', parts: $parts);

        $this->assertSame($this->file('<b>1<b>2<b>3<b>4<b>5</b></b></b></b></b>'), $screen->html);
    }

    public function test_parts_that_multiply_are_refused(): void
    {
        $this->expectExceptionObject(new ScreenNotShown(NotShownReason::TooMuchDrawn));

        $this->written(
            '<journal-part src="a"></journal-part>',
            parts: ['a' => str_repeat('<journal-part src="a"></journal-part><i></i>', 30)],
        );
    }

    public function test_a_part_the_version_does_not_have_is_told(): void
    {
        $screen = $this->written('<journal-part src="none">kept?</journal-part>');

        $this->assertSame($this->file(''), $screen->html);
        $this->assertSame([['part_content'], ['part_missing', 'none']], $this->leftOut($screen));
    }
}
