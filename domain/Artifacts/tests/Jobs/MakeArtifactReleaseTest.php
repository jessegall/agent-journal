<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MakeArtifactRelease::class)]
final class MakeArtifactReleaseTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($person);
        $this->lease();
    }

    public function test_it_makes_the_copy_in_one_closed_container_and_seals_it(): void
    {
        $before = count($this->containers);

        $release = $this->readyRelease($this->artifactId);

        $this->assertCount($before + 1, $this->containers);

        $start = $this->containers[$before]->start;

        $this->assertTrue($start->isOffline);
        $this->assertTrue($start->isIsolated);
        $this->assertSame('release', $start->environment->valueOf('PROGRAM')->get());

        $screens = ArtifactReleaseScreen::screensOf($release->id);
        $file = (string) Storage::disk('artifact-releases')->get("{$release->id}/1");

        $this->assertSame(ReleaseState::Ready, $release->state);
        $this->assertSame([[1, 'Home', strlen($file), hash('sha256', $file)]], array_map(
            static fn ($screen): array => [$screen->position, $screen->caption, $screen->length, $screen->digest],
            $screens,
        ));
        $this->assertSame(strlen($file), $release->bytes);
        $this->assertSame([], Storage::disk('artifact-releases')->directories('staging'));
        $this->assertTrue($release->manifest_hash->isDefined());
    }

    public function test_a_report_has_a_narrow_and_a_wide_file(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, 'Findings', ArtifactType::Report)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Found</h1>',
            ],
        ]);

        $release = $this->readyRelease($id);
        $screens = ArtifactReleaseScreen::screensOf($release->id);

        $this->assertSame([[390, 844], [960, 900]], array_map(
            static fn ($screen): array => [$screen->width, $screen->height],
            $screens,
        ));
        $this->assertStringContainsString('width=390', (string) Storage::disk('artifact-releases')->get("{$release->id}/1"));
    }

    public function test_a_screen_that_was_not_made_leaves_no_copy(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;
        $this->exitCode = 1;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ]);

        $this->assertFault(ReleaseFault::ScreenNotShown, $id);
    }

    public function test_it_waits_for_screens_that_are_still_being_made(): void
    {
        Queue::fake([MakeStillScreens::class]);

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ]);

        $this->assertSame(ReleaseState::Preparing, $this->preparedRelease($id)->state);
    }

    public function test_a_printer_that_fails_or_gives_a_changed_byte_leaves_no_copy(): void
    {
        $this->exitCode = 1;

        $this->assertFault(ReleaseFault::NotMade, $this->artifactId);

        $this->exitCode = 0;
        $this->spoil = static fn (string $out): int => (int) File::append("{$out}/1.html", ' ');

        $this->assertFault(ReleaseFault::NotCertain, $this->artifactId);

        $this->spoil = static fn (string $out): int => (int) File::put("{$out}/1.html", str_repeat('a', 5 * 1024 * 1024 + 1));

        $this->assertFault(ReleaseFault::NotCertain, $this->artifactId);
        $this->assertSame([], Storage::disk('artifact-releases')->allFiles());
    }

    public function test_a_full_disk_leaves_no_copy(): void
    {
        // A file where the folder of copies being filled belongs: nothing can be written there.
        Storage::disk('artifact-releases')->put('staging', '');

        $this->assertFault(ReleaseFault::NoRoom, $this->artifactId);
    }

    /**
     * Starts a copy and expects it not to be made for that reason.
     */
    private function assertFault(ReleaseFault $fault, string $artifactId): void
    {
        $release = $this->preparedRelease($artifactId);

        $this->assertSame([ReleaseState::Failed, $fault, 0], [$release->state, $release->fault->get(), $release->bytes]);
    }
}
