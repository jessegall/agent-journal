<?php

declare(strict_types=1);

namespace Tests\Engine\Docker;

use App\Engine\Docker\BuildCacheCeiling;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\UnusedImageCleaner;
use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Demos\Support\DemoRuntime;
use Illuminate\Cache\Repository;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Event;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnusedImageCleaner::class)]
final class UnusedImageCleanerTest extends EngineTestCase
{
    private const int DAY = 86400;

    private SeenDocker $docker;

    /**
     * @var list<string>
     */
    private array $lines = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        Event::listen(function (MessageLogged $logged): void {
            if (str_starts_with($logged->message, 'Docker cleanup')) {
                $this->lines[] = $logged->message;
            }
        });

        $this->app->instance(DockerService::class, $this->docker);
        $this->measureDisk(100);
    }

    public function test_an_image_without_a_name_goes_and_a_new_one_and_one_a_container_has_stay(): void
    {
        $this->docker->startContainer(new ContainerStart('sha256:used', 'sad_mahavira', ['sh']));
        $this->docker->listedImages = [
            $this->listed('sha256:leftover'),
            $this->listed('sha256:building', made: time()),
            $this->listed('sha256:used'),
        ];

        $this->clean();

        $this->assertSame(['sha256:leftover'], $this->docker->removedImages);
    }

    public function test_a_fetched_image_goes_after_the_days_it_stood_unused(): void
    {
        $this->docker->listedImages = [$this->listed('sha256:fetched', ['alpine:3.21'])];

        $this->clean();
        $this->travel(6)->days();
        $this->clean();

        $this->assertSame([], $this->docker->removedImages);

        $this->travel(2)->days();
        $this->clean();

        $this->assertSame(['alpine:3.21'], $this->docker->removedImages);
    }

    public function test_the_days_are_those_of_the_setting(): void
    {
        $this->dispatch(new UpdateSettingCommand(UnusedImageCleaner::RETENTION, 1));
        $this->docker->listedImages = [$this->listed('sha256:fetched', ['alpine:3.21'])];

        $this->clean();
        $this->travel(25)->hours();
        $this->clean();

        $this->assertSame(['alpine:3.21'], $this->docker->removedImages);
    }

    public function test_an_image_used_again_starts_its_days_anew(): void
    {
        $this->docker->listedImages = [$this->listed('sha256:used', ['alpine:3.21'])];

        $this->clean();
        $this->travel(6)->days();
        $container = $this->docker->startContainer(new ContainerStart('sha256:used', 'journal-run', ['sh']));
        $this->clean();
        $this->docker->removeContainer($container->id);
        $this->travel(6)->days();
        $this->clean();

        $this->assertSame([], $this->docker->removedImages);
    }

    public function test_what_the_journal_built_what_a_part_needs_and_what_shares_every_layer_stay(): void
    {
        $demoDigest = substr((string) strrchr(DemoRuntime::IMAGE, '@'), 1);
        $this->docker->listedImages = [
            $this->listed('sha256:agent', ['journal-image:abc']),
            $this->listed('sha256:helper', ['journal-git-clone:latest']),
            $this->listed('sha256:demo', digests: ["node@{$demoDigest}"]),
            $this->listed('sha256:base', ['debian:bookworm'], shared: 100),
        ];

        $this->clean();
        $this->travel(30)->days();
        $this->clean();

        $this->assertSame([], $this->docker->removedImages);
    }

    public function test_an_image_docker_refuses_holds_up_none_of_the_others_and_is_not_counted(): void
    {
        $this->docker->imagesInUse = ['sha256:held'];
        $this->docker->listedImages = [$this->listed('sha256:held'), $this->listed('sha256:free')];

        $this->clean();

        $this->assertSame(['sha256:free'], $this->docker->removedImages);
        $this->assertSame(['Docker cleanup removed 1 images and 0.0 B of build cache, freeing 100.0 B.'], $this->lines);
    }

    public function test_the_build_cache_is_trimmed_to_a_tenth_of_the_disk_between_5_and_20_gigabytes(): void
    {
        $this->docker->listedImages = [$this->listed('sha256:building', made: time())];

        foreach ([20, 100, 900] as $gigabytes) {
            $this->measureDisk($gigabytes);
            $this->clean();
        }

        $this->assertSame([5 * 1073741824, 10 * 1073741824, 20 * 1073741824], $this->docker->buildCacheCeilings);
        $this->assertSame([], $this->lines);
    }

    public function test_a_chosen_ceiling_holds_whatever_the_disk(): void
    {
        $this->dispatch(new UpdateSettingCommand(BuildCacheCeiling::SETTING, 2048));
        $this->docker->listedImages = [$this->listed('sha256:building', made: time())];
        $this->docker->buildCacheFreed = 1073741824;

        $this->clean();

        $this->assertSame([2147483648], $this->docker->buildCacheCeilings);
        $this->assertSame(['Docker cleanup removed 0 images and 1.0 GB of build cache, freeing 1.0 GB.'], $this->lines);
    }

    public function test_the_cache_stays_while_the_disk_was_never_measured_which_is_then_asked_for(): void
    {
        $this->app->make(Repository::class)->forget(VolumeDiskReader::KEPT_KEY);
        $this->docker->listedImages = [$this->listed('sha256:building', made: time())];

        $this->clean();

        $this->assertSame([], $this->docker->buildCacheCeilings);
        $this->assertCount(1, $this->app->make(DeferredCallbackCollection::class));
    }

    public function test_a_docker_that_cannot_be_reached_is_left_alone(): void
    {
        $this->docker->isUnreachable = true;

        $this->clean();

        $this->assertSame([[], [], []], [$this->docker->removedImages, $this->docker->buildCacheCeilings, $this->lines]);
    }

    /**
     * One round of the cleaner.
     */
    private function clean(): void
    {
        $this->app->make(UnusedImageCleaner::class)();
    }

    /**
     * Keeps a disk of the size as the last one measured.
     */
    private function measureDisk(int $gigabytes): void
    {
        $this->app->make(Repository::class)->put(VolumeDiskReader::KEPT_KEY, [
            'totalBytes' => $gigabytes * 1073741824,
            'freeBytes' => 1073741824,
        ]);
    }

    /**
     * One image as Docker lists it, of 100 bytes.
     *
     * @param  string  $id
     * @param  list<string>  $tags
     * @param  list<string>  $digests
     * @param  int  $shared
     * @param  int  $made
     * @return ImageListing
     */
    private function listed(
        string $id,
        array $tags = [],
        array $digests = [],
        int $shared = 0,
        int $made = 0,
    ): ImageListing {
        return ImageListing::from([
            'Id' => $id,
            'Created' => $made,
            'Size' => 100,
            'SharedSize' => $shared,
            'RepoTags' => $tags,
            'RepoDigests' => $digests,
        ]);
    }
}
