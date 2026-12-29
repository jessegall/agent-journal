<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Engine\Pruning\RecordPruner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepArtifactFiles::class)]
final class SweepArtifactFilesTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_what_a_check_of_a_zip_left_behind_takes_room_and_goes_within_the_hour(): void
    {
        $disk = $this->app->make(ArtifactDisk::class);
        $source = tmpfile();

        fwrite($source, 'left behind');
        rewind($source);

        $disk->holdOfZip($source, 100, 'README.md');

        fclose($source);

        $this->assertSame(11, $disk->bytesHeldOfZips());

        $this->travel(56)->minutes();
        $this->sweep();

        $this->assertSame(0, $disk->bytesHeldOfZips());
    }

    public function test_a_publish_that_broke_off_leaves_nothing_after_an_hour(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $artifact = Artifact::query()->findOrFail($this->artifactOf($agent)->id);
        $file = SentFileData::new(path: 'style.css', text: 'h1 {}');

        $this->stage($agent, $artifact, [$file]);
        $this->sweep();

        $this->assertSame(1, $this->filesOnDisk());

        $this->travel(61)->minutes();
        $this->sweep();

        $this->assertSame(0, $this->filesOnDisk());
        $this->assertSame(0, ArtifactFile::query()->count());
    }

    public function test_a_file_of_a_version_that_is_gone_goes_unless_another_version_names_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => 'first',
            ],
            [
                'path' => 'style.css',
                'text' => 'h1 {}',
            ],
        ]);

        $this->publish($agent, $id, 1, [[
            'path' => 'screens/home.html',
            'text' => 'second',
        ]]);

        $this->publish($agent, $id, 2, [[
            'path' => 'screens/home.html',
            'text' => 'third',
        ]]);

        $this->dispatch(new UpdateSettingCommand(ArtifactVersion::KEPT, 1));

        $this->app->make(RecordPruner::class)();

        $this->travel(61)->minutes();
        $this->sweep();

        $this->assertSame([2, 3], Artifact::query()->findOrFail($id)->versions()->orderBy('number')->pluck('number')->all());
        $this->assertSame(4, $this->filesOnDisk());

        $this->dispatch(new DeleteArtifactCommand($id));
        $this->sweep();

        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }

    public function test_a_finished_screen_stays_while_a_version_names_it_and_counts_as_room(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => 'first',
            ],
        ]);

        $screen = ArtifactScreen::query()->firstOrFail();
        $kept = ArtifactFile::bytesKept();

        $this->travel(61)->minutes();
        $this->sweep();

        $this->assertNotSame('', $this->app->make(ArtifactDisk::class)->read($screen->file_digest->get()));
        $this->assertSame($kept, ArtifactFile::bytesKept());
        $this->assertGreaterThan($screen->file_size, $kept);
    }

    /**
     * Runs the sweep now.
     */
    private function sweep(): void
    {
        $this->app->call([new SweepArtifactFiles(), 'handle']);
    }
}
