<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\RemakeStillScreens\RemakeStillScreensCommand;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RemakeStillScreensCommand::class)]
final class RemakeStillScreensTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShowsScreens;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    #[WritesRecords('a screen as a writer before an update leaves it')]
    public function test_a_screen_of_another_writer_is_made_anew_and_its_publisher_hears_nothing_again(): void
    {
        [, , $screen] = $this->publishedScreen();

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        Event::fake([ArtifactScreensMade::class]);

        $this->dispatch(new RemakeStillScreensCommand([$screen->id]));

        $made = ArtifactScreen::query()->findOrFail($screen->id);

        $this->assertSame(ScreenState::Shown, $made->state);
        $this->assertSame($this->app->make(StillRules::class)->number(), $made->rules->get());
        $this->assertCount(2, $this->containers);
        Event::assertNotDispatched(ArtifactScreensMade::class);
    }

    #[WritesRecords('a screen as a writer before an update leaves it')]
    public function test_the_file_a_screen_had_is_swept_away(): void
    {
        [, , $screen] = $this->publishedScreen();
        $old = $screen->file_digest->get();

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        Queue::fake();

        $this->dispatch(new RemakeStillScreensCommand([$screen->id]));

        $this->travel(2)->hours();

        $this->app->call([new SweepArtifactFiles(), 'handle']);

        $this->assertFalse(ArtifactFile::query()->forDigests([$old])->exists());
        Storage::disk('artifacts')->assertMissing(substr($old, 0, 2).'/'.$old);
    }

    #[WritesRecords('a screen as a writer before an update leaves it, beside a twin the writer of now drew')]
    public function test_a_screen_whose_source_was_drawn_meanwhile_takes_that_over_and_starts_no_container(): void
    {
        [$agent, $id, $screen] = $this->publishedScreen();

        $this->publish($agent, $id, 1, [], change: 'Nothing that a screen is made of.');

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        $this->dispatch(new RemakeStillScreensCommand([$screen->id]));

        $this->assertSame(
            $this->app->make(StillRules::class)->number(),
            ArtifactScreen::query()->findOrFail($screen->id)->rules->get(),
        );
        $this->assertCount(1, $this->containers);
    }

    public function test_a_screen_of_the_writer_of_now_is_left_alone(): void
    {
        [, , $screen] = $this->publishedScreen();

        $this->dispatch(new RemakeStillScreensCommand([$screen->id]));

        $this->assertCount(1, $this->containers);
    }
}
