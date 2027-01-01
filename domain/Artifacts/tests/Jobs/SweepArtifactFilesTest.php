<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Engine\Pruning\RecordPruner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Commands\DeferArtifactFileRemoval\DeferArtifactFileRemovalCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactFileRemoval;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\StillScreenMaker;
use Domain\Artifacts\Support\UnnamedFileRemover;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepArtifactFiles::class)]
final class SweepArtifactFilesTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    public function test_a_round_with_nothing_due_opens_no_folder(): void
    {
        $this->keptDigests(3, 'kept');

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldNotReceive('path', 'allFiles', 'files');

        Storage::set('artifacts', $disk);

        $this->sweep();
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
        $artifactId = $this->artifactOf($agent)->id;

        $this->publish($agent, $artifactId, 0, [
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

        $this->publish($agent, $artifactId, 1, [[
            'path' => 'screens/home.html',
            'text' => 'second',
        ]]);

        $this->publish($agent, $artifactId, 2, [[
            'path' => 'screens/home.html',
            'text' => 'third',
        ]]);

        $this->dispatch(new UpdateSettingCommand(ArtifactVersion::KEPT, 1));

        $this->app->make(RecordPruner::class)();

        $this->travel(61)->minutes();
        $this->sweep();

        $this->assertSame([2, 3], Artifact::query()->findOrFail($artifactId)->versions()->orderBy('number')->pluck('number')->all());
        $this->assertSame(4, $this->filesOnDisk());

        $this->dispatch(new DeleteArtifactCommand($artifactId));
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

    public function test_bytes_whose_room_was_given_back_by_a_worker_that_stopped_go_at_a_later_round(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $artifact = Artifact::query()->findOrFail($this->artifactOf($agent)->id);
        $shared = SentFileData::new(path: 'style.css', text: 'h1 {}');
        $alone = SentFileData::new(path: 'parts/other.html', text: '<p></p>');

        $staged = $this->stage($agent, $artifact, [$shared, $alone]);

        $this->stage($agent, $artifact, [$shared]);

        $this->dispatch(new RemoveArtifactFilesCommand(array_column($staged, 'fileId')));

        $this->assertSame(2, $this->filesOnDisk());

        $this->sweep();

        $this->assertSame(['h1 {}'], $this->contentsOnDisk());
    }

    public function test_a_screen_written_by_a_worker_that_stopped_before_recording_it_goes_after_an_hour(): void
    {
        $this->actor();

        Queue::fake();

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => 'first',
            ],
        ]);

        $screens = ArtifactScreen::query()->get();
        $disk = Storage::disk('artifacts');
        $before = count($disk->allFiles());

        [$written] = $this->app->make(StillScreenMaker::class)->make($screens->firstOrFail()->version_id, $screens->all());

        $this->assertTrue($written->fileDigest->isDefined(), $written->reason->getOrElse(''));

        $this->sweep();

        $this->assertCount($before + 1, $disk->allFiles());

        $this->travel(61)->minutes();
        $this->sweep();

        $this->assertCount($before, $disk->allFiles());
    }

    public function test_a_removal_that_stopped_halfway_is_finished_and_bytes_named_again_are_put_back(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $artifact = Artifact::query()->findOrFail($this->artifactOf($agent)->id);
        $kept = SentFileData::new(path: 'style.css', text: 'h1 {}');
        $gone = SentFileData::new(path: 'parts/other.html', text: '<p></p>');

        [$first] = $this->stage($agent, $artifact, [$gone]);
        [$second] = $this->stage($agent, $artifact, [$kept]);

        $this->dispatch(new RemoveArtifactFilesCommand([$first->fileId]));
        $this->dispatch(new DeferArtifactFileRemovalCommand($second->digest));

        foreach ([$first->digest, $second->digest] as $digest) {
            Storage::disk('artifacts')->move(substr($digest, 0, 2).'/'.$digest, 'leaving/'.$digest);
        }

        $this->travel(61)->minutes();

        $this->app->make(UnnamedFileRemover::class)->remove([$first->digest, $second->digest]);

        $this->assertSame(['h1 {}'], $this->contentsOnDisk());
        $this->assertSame([], ArtifactFileRemoval::dueDigests(10));
    }

    public function test_a_hundred_files_are_checked_for_their_names_no_more_often_than_one(): void
    {
        $remover = $this->app->make(UnnamedFileRemover::class);
        $one = $this->keptDigests(1, 'one');
        $hundred = $this->keptDigests(100, 'many');

        $few = $this->queriesOn('artifact_screens', fn () => $remover->remove($one));
        $many = $this->queriesOn('artifact_screens', fn () => $remover->remove($hundred));

        $this->assertCount(count($few), $many);
        $this->assertSame(0, $this->filesOnDisk());
    }

    public function test_bytes_named_while_they_leave_are_put_back(): void
    {
        $actorId = $this->actor()->actorId();
        [$digest] = $this->keptDigests(1, 'late');
        $isNamed = false;

        DB::listen(function (QueryExecuted $query) use ($actorId, $digest, &$isNamed): void {
            if (! $isNamed && str_contains($query->sql, '"artifact_playings"')) {
                $isNamed = true;

                $this->seedAsCommand(static fn () => ArtifactFile::finished($actorId, $digest, 6));
            }
        });

        $this->app->make(UnnamedFileRemover::class)->remove([$digest]);

        $this->assertContains('late 1', $this->contentsOnDisk());
    }

    /**
     * Keeps so many files that nothing names, and gives their digests.
     *
     * @return list<string>
     */
    private function keptDigests(int $count, string $words): array
    {
        $disk = $this->app->make(ArtifactDisk::class);

        return array_map(function (int $number) use ($disk, $words): string {
            $source = tmpfile();

            fwrite($source, "{$words} {$number}");
            rewind($source);

            $held = $disk->hold($source, 100, 'style.css');

            fclose($source);
            $disk->keep($held);

            return $held->digest;
        }, range(1, $count));
    }

    /**
     * The content of each file on the disk.
     *
     * @return list<string>
     */
    private function contentsOnDisk(): array
    {
        $disk = Storage::disk('artifacts');

        return array_map(static fn (string $path): string => $disk->get($path), $disk->allFiles());
    }

    /**
     * Runs the sweep now.
     */
    private function sweep(): void
    {
        $this->app->call([new SweepArtifactFiles(), 'handle']);
    }
}
