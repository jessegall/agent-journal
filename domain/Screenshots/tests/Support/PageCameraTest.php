<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Support;

use Domain\Screenshots\Dto\Picture;
use Domain\Screenshots\Dto\Shot;
use Domain\Screenshots\Support\PageCamera;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageCamera::class)]
final class PageCameraTest extends EngineTestCase
{
    use FakesBrowser;

    public function test_one_closed_container_takes_every_shot_writes_to_no_disk_and_leaves_nothing(): void
    {
        $work = $this->fakeBrowser();

        $pictures = $this->taken([$this->shot('wide'), $this->shot('phone')]);

        $this->assertCount(1, $this->browserRuns);
        $this->assertSame([], $this->gateStarts);

        $start = $this->browserRuns[0]->start;

        $this->assertSame('sha256:browser', $start->image);
        $this->assertTrue($this->browserRuns[0]->dockerfile->isEmpty());
        $this->assertTrue($start->isOffline);
        $this->assertTrue($start->isIsolated);
        $this->assertCount(1, $start->mounts);
        $this->assertTrue($start->mounts[0]->isReadOnly);
        $this->assertSame(45, $this->browserRuns[0]->secondsLimit);
        $this->assertSame([$this->picture, $this->picture], [$pictures[0]->png->get(), $pictures[1]->png->get()]);
        $this->assertSame([], File::directories($work));
    }

    public function test_what_the_journal_says_and_what_the_page_says_stand_apart(): void
    {
        $this->fakeBrowser();

        $this->browserReport = [
            'status' => 404,
            'isLoading' => true,
            'isCut' => true,
            'isElementMissing' => true,
            'console' => ['boom'],
            'unloaded' => ['https://example.com/a.png'],
        ];

        $picture = $this->taken([$this->shot('wide')])[0];

        $this->assertSame([
            __('screenshots.mcp.tools.create.problem.status', ['status' => 404]),
            __('screenshots.mcp.tools.create.problem.still_loading', ['seconds' => 6]),
            __('screenshots.mcp.tools.create.problem.cut', ['height' => 4000]),
            __('screenshots.mcp.tools.create.problem.no_element'),
        ], $picture->problems);
        $this->assertSame([
            __('screenshots.mcp.tools.create.problem.console', ['line' => 'boom']),
            __('screenshots.mcp.tools.create.problem.unloaded', ['address' => 'https://example.com/a.png']),
        ], $picture->pageSays);
    }

    public function test_a_report_of_a_taken_over_browser_is_cut_and_its_wrong_types_dropped(): void
    {
        $this->fakeBrowser();

        $this->browserReport = [
            'status' => 'high',
            'isCut' => 'yes',
            'console' => [['nested'], ...array_fill(0, 50, str_repeat('a', 5000))],
            'unloaded' => 'all',
        ];

        $picture = $this->taken([$this->shot('wide')])[0];

        $this->assertSame([], $picture->problems);
        $this->assertCount(10, $picture->pageSays);
        $this->assertSame(
            __('screenshots.mcp.tools.create.problem.console', ['line' => str_repeat('a', 200)]),
            $picture->pageSays[0],
        );
    }

    #[DataProvider('refusedPictures')]
    public function test_what_is_no_png_of_a_size_that_may_be_given_is_not_given(int $width, string $start): void
    {
        $this->fakeBrowser();
        $this->picture = $start === 'png' ? self::pictureOfSize($width, 3) : $start;

        $picture = $this->taken([$this->shot('wide')])[0];

        $this->assertTrue($picture->png->isEmpty());
        $this->assertSame([__('screenshots.mcp.tools.create.problem.not_taken')], $picture->problems);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function refusedPictures(): array
    {
        return [
            'too wide' => [20_000, 'png'],
            'text' => [4, 'picture 0'],
            'too many bytes' => [4, "\x89PNG\r\n\x1a\n".str_repeat('a', 5_000_000)],
        ];
    }

    public function test_a_shot_without_a_picture_says_so(): void
    {
        $this->fakeBrowser();
        $this->takesPictures = false;

        $picture = $this->taken([$this->shot('wide')])[0];

        $this->assertTrue($picture->png->isEmpty());
        $this->assertSame([__('screenshots.mcp.tools.create.problem.not_taken')], $picture->problems);
    }

    /**
     * The pictures of one whole run.
     *
     * @param  list<Shot>  $shots
     * @return list<Picture>
     */
    private function taken(array $shots): array
    {
        $camera = $this->app->make(PageCamera::class);
        $run = $camera->prepare($shots);
        $names = array_map(static fn (Shot $shot): string => $shot->name, $shots);

        $camera->shoot($run, $names, 'sha256:browser', 'agent');

        return $camera->collect($run);
    }

    private function shot(string $name): Shot
    {
        return new Shot($name, '<h1>Orders</h1>', 1280, 800, false);
    }
}
