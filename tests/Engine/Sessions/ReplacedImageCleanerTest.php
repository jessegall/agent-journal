<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Domains\ConnectionLock;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\PreviousImageStorage;
use App\Engine\Sessions\ReplacedImageCleaner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplacedImageCleaner::class)]
final class ReplacedImageCleanerTest extends EngineTestCase
{
    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    public function test_the_newest_builds_of_each_image_stay_and_the_older_ones_go_whatever_their_age(): void
    {
        $builds = array_map(fn (int $number): DriverImage => $this->buildOf('web', $number), range(1, 4));
        $other = $this->buildOf('other', 1);

        $this->letHoldsEnd();
        $this->clean();

        $this->assertGone($builds[0], $builds[1]);
        $this->assertStays($builds[2], $builds[3], $other);
    }

    public function test_clearing_previous_versions_keeps_the_newest_and_what_a_container_has(): void
    {
        $inContainer = $this->buildOf('web', 1);
        $old = $this->buildOf('web', 2);
        $newest = $this->buildOf('web', 3);

        $start = ContainerStart::shortLived($inContainer->image_digest->get(), new EnvironmentVariableBag(), []);
        $this->docker->startContainer($start);
        $this->docker->listedImages = [new ImageListing($old->image_digest->get(), 1, 40, 0)];
        $this->travel(10)->minutes();

        $this->assertSame(0, $this->app->make(PreviousImageStorage::class)->clearOldest(PHP_INT_MAX));
        $this->travel(1)->hours();

        $freed = $this->app->make(PreviousImageStorage::class)->clearOldest(PHP_INT_MAX);

        $this->assertSame(40, $freed);
        $this->assertGone($old);
        $this->assertStays($inContainer, $newest);
    }

    public function test_the_number_of_builds_kept_is_a_setting_and_never_less_than_one(): void
    {
        $builds = array_map(fn (int $number): DriverImage => $this->buildOf('web', $number), range(1, 4));

        $this->letHoldsEnd();
        $this->dispatch(new UpdateSettingCommand(DriverImage::KEPT, 3));
        $this->clean();

        $this->assertGone($builds[0]);
        $this->assertStays($builds[1], $builds[2], $builds[3]);

        $this->dispatch(new UpdateSettingCommand(DriverImage::KEPT, 0));
        $this->clean();

        $this->assertGone($builds[1], $builds[2]);
        $this->assertStays($builds[3]);
    }

    public function test_an_old_build_used_again_counts_as_the_newest(): void
    {
        $first = $this->buildOf('web', 1);

        $this->buildOf('web', 2);
        $this->buildOf('web', 3);
        $this->buildOf('web', 1);

        $this->letHoldsEnd();
        $this->clean();

        $this->assertStays($first);
    }

    #[WritesRecords('a build of an older version, from before builds had a name')]
    public function test_a_build_without_a_name_goes_once_nothing_uses_it(): void
    {
        $builds = array_map(fn (int $number): DriverImage => $this->buildOf("web-{$number}", $number), range(1, 3));

        DriverImage::query()->whereKey([$builds[0]->id, $builds[1]->id])->update(['name' => null]);

        $this->letHoldsEnd();
        $this->clean();

        $this->assertGone($builds[0], $builds[1]);
        $this->assertStays($builds[2]);
    }

    public function test_the_image_a_driver_runs_on_now_stays(): void
    {
        $image = $this->publishedImage($this->claudeDefinition());

        foreach (range(1, 3) as $number) {
            $this->buildOf($this->claudeDefinition()->name, $number);
        }

        $this->letHoldsEnd();
        $this->clean();

        $this->assertStays($image);
    }

    public function test_an_old_build_a_container_or_an_open_run_has_stays_until_it_lets_go(): void
    {
        $inContainer = $this->buildOf('web', 1);
        $inRun = $this->buildOf('web', 2);

        $this->buildOf('web', 3);
        $this->buildOf('web', 4);

        $start = ContainerStart::shortLived($inContainer->image_digest->get(), new EnvironmentVariableBag(), []);
        $container = $this->docker->startContainer($start);

        $this->docker->endContainer($container->name);
        $this->openRunOn($inRun);

        $this->letHoldsEnd();
        $this->clean();

        $this->assertStays($inContainer, $inRun);

        $this->docker->removeContainer($container->id);

        $this->endRuns();

        $this->clean();

        $this->assertGone($inContainer, $inRun);
    }

    public function test_an_old_build_a_start_holds_stays_until_the_hold_ends(): void
    {
        $held = $this->buildOf('web', 1);

        $this->buildOf('web', 2);
        $this->buildOf('web', 3);

        $this->clean();

        $this->assertStays($held);

        $this->letHoldsEnd();
        $this->clean();

        $this->assertGone($held);
    }

    public function test_an_old_build_stays_until_a_saved_session_moves_off_it(): void
    {
        $previous = $this->buildOf('web', 1);
        $this->buildOf('web', 2);
        $current = $this->buildOf('web', 3);

        $actor = $this->actor();

        $this->recordSessionOn($actor, $previous);
        $this->letHoldsEnd();
        $this->clean();

        $this->assertStays($previous);

        $this->recordSessionOn($actor, $current);
        $this->clean();

        $this->assertGone($previous);
        $this->assertStays($current);
    }

    public function test_an_image_whose_key_is_being_worked_on_stays(): void
    {
        $image = $this->buildOf('web', 1);

        $this->buildOf('web', 2);
        $this->buildOf('web', 3);

        $this->letHoldsEnd();

        $name = "driver-image:{$image->installation}:{$image->machine}:{$image->platform}:{$image->content_key}";

        // Another worker has a connection of its own.
        $worker = DB::connectUsing('worker', config()->array('database.connections.pgsql'), force: true);

        $this->assertTrue(ConnectionLock::named($worker, $name)->tryAcquire());

        $this->clean();

        $this->assertStays($image);
    }

    public function test_an_image_without_a_record_goes_unless_a_container_has_it(): void
    {
        $this->docker->heldImages = [
            'journal-image:lost' => 'sha256:lost',
            'journal-image:running' => 'sha256:running',
            'golang:1.25' => 'sha256:golang',
        ];

        $this->docker->startContainer(ContainerStart::shortLived('sha256:running', new EnvironmentVariableBag(), []));
        $this->clean();

        $this->assertSame(['journal-image:running', 'golang:1.25'], array_keys($this->docker->heldImages));
    }

    public function test_docker_is_not_asked_for_its_containers_while_no_image_can_go(): void
    {
        $this->buildOf('web', 1);
        $this->buildOf('web', 2);

        $this->letHoldsEnd();
        $this->clean();

        $this->assertSame(0, $this->docker->containerListings);
    }

    public function test_one_run_removes_a_few_and_the_next_run_goes_on(): void
    {
        foreach (range(1, 14) as $number) {
            $this->buildOf('web', $number);
        }

        $this->letHoldsEnd();
        $this->clean();

        $this->assertCount(4, $this->docker->heldImages);

        $this->clean();

        $this->assertCount(2, $this->docker->heldImages);
    }

    /**
     * Runs the cleaner as the schedule does.
     */
    private function clean(): void
    {
        $events = $this->app->make(Schedule::class)->events();
        $cleaning = array_find($events, static fn (Event $event): bool => $event->description === 'remove-old-images');

        $this->assertNotNull($cleaning);

        $cleaning->run($this->app);
    }

    /**
     * Lets time pass until no start holds an image any more.
     */
    private function letHoldsEnd(): void
    {
        $this->travel(1)->hours();
    }

    /**
     * The build of the number of the image with the name, a minute after the build before it.
     */
    private function buildOf(string $name, int $number): DriverImage
    {
        $this->travel(1)->minutes();

        $key = hash('sha256', "{$name} {$number}");
        $recipe = $this->claudeDefinition()->recipe;
        $definition = ImageDefinition::of($key, $name, '/', [], $recipe);

        return $this->publishedImage($definition);
    }

    /**
     * Leaves a run open on the image.
     */
    private function openRunOn(DriverImage $image): void
    {
        $receipt = DriverImageData::from([
            'providerDigest' => $image->content_key,
            'machine' => $image->machine,
            'platform' => $image->platform,
            'imageDigest' => $image->image_digest->get(),
        ]);

        $actorId = $this->actor()->actorId();
        $command = new CreateDriverRunCommand(
            $actorId,
            'chat',
            hash('sha256', 'token'),
            StreamJsonDriver::class,
            driverImage: new Some($receipt),
        );

        $this->dispatch($command);
    }

    /**
     * Records the same conversation on the image it last used.
     */
    private function recordSessionOn(Actor $actor, DriverImage $image): void
    {
        $receipt = DriverImageData::from([
            'providerDigest' => 'provider',
            'machine' => $image->machine,
            'platform' => $image->platform,
            'imageDigest' => $image->image_digest->get(),
        ]);

        $this->recordSession($actor, StreamJsonDriver::class, 'conversation', new Some($receipt));

        $this->endRuns();
    }

    /**
     * Ends every run that is still open.
     */
    private function endRuns(): void
    {
        foreach (DriverRun::query()->notEnded()->pluck('id') as $runId) {
            $this->dispatch(new EndDriverRunCommand($runId));
        }
    }

    /**
     * Asserts that Docker still holds each image.
     */
    private function assertStays(DriverImage ...$images): void
    {
        foreach ($images as $image) {
            $this->assertArrayHasKey($image->private_tag, $this->docker->heldImages);
        }
    }

    /**
     * Asserts that Docker holds none of the images and their removal is recorded.
     */
    private function assertGone(DriverImage ...$images): void
    {
        foreach ($images as $image) {
            $this->assertArrayNotHasKey($image->private_tag, $this->docker->heldImages);
            $this->assertTrue($image->refresh()->status->is(DriverImageStatus::Removed));
            $this->assertTrue($image->removed_at->isDefined());
        }
    }

    /**
     * The plan of the image Claude runs on now.
     */
    private function claudeDefinition(): ImageDefinition
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        return $this->app->make(ProviderImageDescriber::class)->definition($claude);
    }

    /**
     * The image of the plan, built and published.
     */
    private function publishedImage(ImageDefinition $definition): DriverImage
    {
        $this->app->make(DriverImageResolver::class)->obtain(
            $definition,
            CarbonImmutable::now()->addMinutes(5),
            static function (): void {},
            static function (): void {},
        );

        return DriverImage::query()->where('content_key', $definition->key)->sole();
    }
}
