<?php

declare(strict_types=1);

namespace Tests\Engine\Storage;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Contracts\InstallationId;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\Jobs\MeasureStorage;
use App\Engine\Storage\StorageLimit;
use App\Engine\Storage\StorageReport;
use Domain\Notifications\Models\Notification;
use Domain\Terminals\Support\MachineSizeCache;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MeasureStorage::class)]
final class MeasureStorageTest extends EngineTestCase
{
    private SeenDocker $docker;

    private string $backups;

    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->docker->output = self::report(209715200, 157286400);
        $this->app->instance(DockerService::class, $this->docker);

        $this->backups = storage_path('framework/testing/backups-'.Str::ulid());
        $this->app->make(Filesystem::class)->ensureDirectoryExists($this->backups);
        config()->set('projects.backups_folder', $this->backups);
    }

    protected function tearDown(): void
    {
        $this->app->make(Filesystem::class)->deleteDirectory($this->backups);

        parent::tearDown();
    }

    private static function report(int $totalKilobytes, int $freeKilobytes): string
    {
        $used = $totalKilobytes - $freeKilobytes;

        return "Filesystem 1024-blocks Used Available Capacity Mounted on\n"
            ."/dev/vda1 {$totalKilobytes} {$used} {$freeKilobytes} 25% /files\n";
    }

    public function test_each_kind_takes_what_docker_counts_for_it(): void
    {
        $this->docker->buildCacheBytes = 300;
        $this->docker->listedImages = [
            new ImageListing('sha256:one', 1, 50, 0, new Some(['alpine:3.21'])),
        ];
        $this->docker->volumes = [
            $this->volume('journal-repository', 'repository'),
            $this->volume('journal-clean', 'clean-copies'),
            $this->volume('journal-worktree', 'worktree'),
        ];
        $this->docker->volumeSizes = [
            'journal-repository' => 7,
            'journal-clean' => 11,
            'journal-worktree' => 13,
        ];

        $this->measure();

        $bytes = $this->app->make(StorageReport::class)->bytesByKind();

        $this->assertSame(300, $bytes[StorageKind::BuildCache->value]);
        $this->assertSame(50, $bytes[StorageKind::Images->value]);
        $this->assertSame(0, $bytes[StorageKind::PreviousVersions->value]);
        $this->assertSame(11, $bytes[StorageKind::CleanCopies->value]);
        $this->assertSame(7, $bytes[StorageKind::Volumes->value]);
        $this->assertGreaterThan(0, $bytes[StorageKind::Database->value]);
    }

    public function test_docker_is_asked_once_in_a_round(): void
    {
        $this->measure();

        $this->assertSame(1, $this->docker->usageReads);
    }

    public function test_over_the_limit_what_can_be_made_again_goes_and_files_and_backups_stay(): void
    {
        $this->dispatch(new UpdateSettingCommand(StorageLimit::SETTING, 1));
        $this->docker->buildCacheBytes = 2 * StorageLimit::GIGABYTE;
        $this->docker->buildCacheFreed = 2 * StorageLimit::GIGABYTE;
        $this->docker->protectedBuildCacheBytes = StorageLimit::GIGABYTE;
        $this->docker->buildCacheBytes += StorageLimit::GIGABYTE;
        $this->docker->volumes = [
            $this->volume('journal-repository', 'repository'),
            $this->volume('journal-clean', 'clean-copies'),
        ];
        $this->docker->volumeSizes = [
            'journal-repository' => StorageLimit::GIGABYTE,
            'journal-clean' => StorageLimit::GIGABYTE,
        ];
        $backup = "{$this->backups}/project.backup";
        $this->app->make(Filesystem::class)->put($backup, 'kept');

        $this->measure();

        $this->assertSame([StorageLimit::GIGABYTE], $this->docker->buildCacheCeilings);
        $this->assertSame([], $this->docker->removedVolumes);
        $this->assertFileExists($backup);
        $this->assertSame(StorageLimit::GIGABYTE, $this->app->make(StorageReport::class)->clearableBytes());
    }

    public function test_within_the_limit_nothing_goes(): void
    {
        $this->docker->volumes = [$this->volume('journal-clean', 'clean-copies')];
        $this->docker->volumeSizes = ['journal-clean' => StorageLimit::GIGABYTE];

        $this->measure();

        $this->assertSame([], $this->docker->removedVolumes);
        $this->assertSame([], $this->docker->buildCacheCeilings);
    }

    public function test_chats_over_the_cache_limit_trigger_no_cleanup(): void
    {
        $this->dispatch(new UpdateSettingCommand(StorageLimit::SETTING, 1));
        $this->docker->buildCacheBytes = 500;
        $sizes = $this->app->make(MachineSizeCache::class);
        $sizes->record(HealthMeasure::ChatFolders, 'project', 2 * StorageLimit::GIGABYTE);

        $this->measure();

        $this->assertSame([], $this->docker->buildCacheCeilings);
        $this->assertSame(500, $this->app->make(StorageReport::class)->clearableBytes());
    }

    public function test_a_disk_shortage_waits_six_hours_after_an_unsuccessful_cleanup(): void
    {
        $this->docker->output = self::report(209715200, 10485760);
        $this->docker->buildCacheBytes = 500;

        $this->measure();
        $this->travel(1)->hours();
        $this->measure();

        $this->assertSame([0], $this->docker->buildCacheCeilings);

        $this->travel(5)->hours();
        $this->measure();

        $this->assertSame([0, 0], $this->docker->buildCacheCeilings);
    }

    public function test_the_limit_nobody_chose_follows_the_disk_between_its_bounds(): void
    {
        $this->docker->output = self::report(1048576000, 1048575999);

        $this->measure();

        $this->assertSame(100, $this->app->make(StorageLimit::class)->defaultGigabytes());
    }

    public function test_clearing_that_was_not_enough_is_told_once_until_the_journal_was_under_its_limit(): void
    {
        $this->actingOwner();
        $this->dispatch(new UpdateSettingCommand(StorageLimit::SETTING, 1));
        $this->docker->buildCacheBytes = 2 * StorageLimit::GIGABYTE;

        $this->measure();
        $this->travel(1)->hours();
        $this->measure();

        $this->assertSame(1, Notification::query()->count());

        $this->docker->buildCacheBytes = 1;
        $this->travel(1)->hours();
        $this->measure();
        $this->docker->buildCacheBytes = 2 * StorageLimit::GIGABYTE;
        $this->travel(1)->hours();
        $this->measure();

        $this->assertSame(2, Notification::query()->count());
    }

    public function test_the_dumps_of_the_database_count_as_backups(): void
    {
        $this->app->make(Filesystem::class)->put("{$this->backups}/journal.sql", 'dump!');
        config()->set('journal.database_dumps_folder', $this->backups);
        config()->set('projects.backups_folder', "{$this->backups}/none");

        $this->measure();

        $this->assertSame(5, $this->app->make(StorageReport::class)->bytesByKind()[StorageKind::Backups->value]);
    }

    private function measure(): void
    {
        $this->app->call([new MeasureStorage(), 'handle']);
    }

    private function volume(string $name, string $purpose): VolumeInspection
    {
        return new VolumeInspection($name, '2026-12-09T09:24:16Z', [
            VolumeLabel::Installation->value => $this->app->make(InstallationId::class)->value(),
            VolumeLabel::Purpose->value => $purpose,
        ]);
    }
}
