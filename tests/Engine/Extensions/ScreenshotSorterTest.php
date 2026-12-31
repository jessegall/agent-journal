<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Reading\ScreenshotSorter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenshotSorter::class)]
final class ScreenshotSorterTest extends EngineTestCase
{
    use DrawsScreenshots;

    public function test_the_good_ones_come_in_the_order_of_their_names_with_their_captions(): void
    {
        $sorted = new ScreenshotSorter()->sort(
            [
                'screenshots/02-week.webp' => $this->webp(800, 500),
                'screenshots/01-cookbook.png' => $this->png(640, 400),
                'resources/logo.png' => $this->png(10, 10),
            ],
            ['recipes.screenshots.01-cookbook' => 'Every recipe in one place'],
        );

        $this->assertSame([], $sorted->wrong);
        $this->assertSame(['01-cookbook.png', '02-week.webp'], array_column($sorted->shown, 'name'));
        $this->assertSame(['image/png', 'image/webp'], array_column($sorted->shown, 'type'));
        $this->assertSame([640, 800], array_column($sorted->shown, 'width'));
        $this->assertSame('Every recipe in one place', $sorted->shown[0]->caption->get());
        $this->assertTrue($sorted->shown[1]->caption->isEmpty());
    }

    public function test_what_is_no_picture_or_too_large_is_left_out(): void
    {
        $sorted = new ScreenshotSorter()->sort([
            'screenshots/drawing.png' => '<svg onload="alert(1)"></svg>',
            'screenshots/heavy.png' => $this->png(10, 10).str_repeat('x', ScreenshotSorter::BYTES_LIMIT),
            'screenshots/wide.png' => $this->png(ScreenshotSorter::WIDTH_LIMIT + 1, 10),
            'screenshots/high.webp' => $this->webp(10, ScreenshotSorter::HEIGHT_LIMIT + 1),
            'screenshots/inner/one.png' => $this->png(10, 10),
        ]);

        $this->assertSame([], $sorted->shown);
        $this->assertSame(
            ['drawing.png', 'heavy.png', 'high.webp', 'inner/one.png', 'wide.png'],
            array_keys($sorted->wrong),
        );
    }

    public function test_only_the_first_six_are_shown(): void
    {
        $files = [];

        foreach (range(1, 7) as $number) {
            $files["screenshots/{$number}.png"] = $this->png(10, 10);
        }

        $sorted = new ScreenshotSorter()->sort($files);

        $this->assertCount(ScreenshotSorter::SHOWN_LIMIT, $sorted->shown);
        $this->assertSame(['7.png'], array_keys($sorted->wrong));
    }
}
