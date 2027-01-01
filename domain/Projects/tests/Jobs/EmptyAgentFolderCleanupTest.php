<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Projects\ScratchVolumeResolver;
use Carbon\CarbonInterface;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\EmptyAgentFolderCleanup;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(EmptyAgentFolderCleanup::class)]
final class EmptyAgentFolderCleanupTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsStorage;

    /**
     * What the script prints of an empty folder: the digest of an empty text, and no entries.
     */
    private const string EMPTY = "file\ne3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855\n";

    private const string CUT_OFF = "file\nnotes-digest\n";

    private const string WITH_NOTES = "file\nnotes-digest\n12 notes.txt\n";

    public function test_an_empty_folder_of_a_deleted_agent_goes_after_the_waiting_days(): void
    {
        $docker = $this->agentsDocker();
        $volume = $this->folderLeftIn($docker, self::EMPTY);

        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([$volume], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 0);
    }

    public function test_an_empty_folder_stays_within_the_waiting_days(): void
    {
        $docker = $this->agentsDocker();

        $this->folderLeftIn($docker, self::EMPTY);
        $this->travel(2)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 1);
    }

    public function test_a_folder_with_a_file_in_it_stays_for_the_user(): void
    {
        $docker = $this->agentsDocker();

        $this->folderLeftIn($docker, self::WITH_NOTES);
        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 1);
    }

    public function test_a_listing_that_was_cut_off_is_not_taken_for_an_empty_folder(): void
    {
        $docker = $this->agentsDocker();

        $this->folderLeftIn($docker, self::CUT_OFF);
        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 1);
    }

    public function test_an_empty_folder_a_container_still_uses_stays(): void
    {
        $docker = $this->agentsDocker();
        $docker->volumesInUse = [$this->folderLeftIn($docker, self::EMPTY)];

        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 1);
    }

    public function test_a_folder_is_looked_in_once_a_day_and_again_the_day_after(): void
    {
        $docker = $this->agentsDocker();

        $this->folderLeftIn($docker, self::WITH_NOTES);
        $this->travel(8)->days();
        $this->runJob();

        $looked = count($docker->startedContainers);

        $this->runJob();

        $this->assertCount($looked, $docker->startedContainers);

        $this->travel(25)->hours();
        $this->runJob();

        $this->assertGreaterThan($looked, count($docker->startedContainers));
    }

    #[WritesRecords('more unused volumes than a test has time to make')]
    public function test_a_round_costs_the_same_with_a_thousand_folders_looked_in_as_with_none(): void
    {
        $docker = $this->agentsDocker();

        $this->folderLeftIn($docker, self::WITH_NOTES);
        $this->travel(8)->days();
        $this->runJob();

        $this->copiesOfTheFolder(5, now());
        $alone = $this->costOfARound($docker);

        $this->copiesOfTheFolder(1000, now()->addDay());
        $this->copiesOfTheFolder(5, now());
        $crowded = $this->costOfARound($docker);

        $this->assertSame($alone, $crowded);
    }

    /**
     * What one round costs: its queries on the volumes, its calls to the cache and the containers it starts.
     *
     * @return array{queries: int, 'cache calls': int, containers: int}
     */
    private function costOfARound(SeenDocker $docker): array
    {
        $cacheCalls = 0;
        $started = count($docker->startedContainers);

        Event::listen([CacheHit::class, CacheMissed::class, KeyWritten::class], static function () use (&$cacheCalls): void {
            $cacheCalls++;
        });

        $queries = $this->queriesOn('unused_volumes', $this->runJob(...));

        Event::forget(CacheHit::class);
        Event::forget(CacheMissed::class);
        Event::forget(KeyWritten::class);

        return [
            'queries' => count($queries),
            'cache calls' => $cacheCalls,
            'containers' => count($docker->startedContainers) - $started,
        ];
    }

    /**
     * Writes that many copies of the one unused folder, each under a name of its own and due at the time.
     */
    #[WritesRecords('more unused volumes than a test has time to make')]
    private function copiesOfTheFolder(int $count, CarbonInterface $dueAt): void
    {
        $row = (array) DB::table('unused_volumes')->oldest('id')->first();
        $rows = [];

        foreach (range(1, $count) as $ignored) {
            $id = strtolower((string) Str::ulid());
            $rows[] = [...$row, 'id' => $id, 'name' => "copy-{$id}", 'look_due_at' => $dueAt];
        }

        DB::table('unused_volumes')->insert($rows);
    }

    /**
     * The own folder of an agent that is deleted, holding what the script prints, as an inspection wrote it down.
     */
    private function folderLeftIn(SeenDocker $docker, string $contents): string
    {
        $scratch = $this->dispatch(new ReserveScratchVolumeCommand($this->actor()->actorId()));
        $name = $this->app->make(ScratchVolumeResolver::class)->reservationOf($scratch)->name();

        $docker->volumes = [$this->volumeOfInstallation($name)];
        $docker->output = $contents;

        Bus::fake([RemakeableVolumeCleanup::class]);

        $this->dispatch(new RecordUnusedVolumesCommand(RecordUnusedVolumesData::new([
            [
                'name' => $name,
                'fault' => VolumeFault::AgentDeleted,
                'madeAt' => $docker->volumes[0]->createdAt,
                'scratchVolumeId' => $scratch->id,
                'agentName' => 'Ada',
            ],
        ])));

        return $name;
    }

    /**
     * Runs the clean-up.
     */
    private function runJob(): void
    {
        $this->app->call([new EmptyAgentFolderCleanup(), 'handle']);
    }
}
