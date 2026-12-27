<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Shell\ProcessQueue;
use App\Http\Controllers\Settings\ApplyResourcesController;
use App\Http\Pages\Settings\ResourcesSettingsPage;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\PageTest;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[PageTest(ResourcesSettingsPage::class)]
#[Tests(ApplyResourcesController::class)]
final class ResourcesSettingsPageTest extends EngineTestCase
{
    use WritesMachineFiles;

    private const string PAGE = '/settings/resources';

    private const array CALCULATED = [
        'total' => null,
        'agentMemory' => null,
        'agents' => null,
        'commands' => null,
        'shortCommands' => null,
    ];

    private string $updates;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->updates = sys_get_temp_dir().'/journal-resources-'.bin2hex(random_bytes(4));
        config(['journal.updates.folder' => $this->updates]);

        $this->writeMachine(14, 14, 8);

        $reports = $this->app->make(ReportedMemoryCache::class);
        $reports->record('actor', new ReportedMemory(24 * MachineShares::GIGABYTE, isShort: false));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->app->make(Filesystem::class)->deleteDirectory($this->updates);

        parent::tearDown();
    }

    public function test_the_page_has_the_machine_what_can_be_chosen_and_the_division_for_each_choice(): void
    {
        $this->actingOwner();

        $this->get(self::PAGE)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('section.key', 'resources')
                ->where('section.line', '24 GB memory · 8 cores')
                ->has('section.settings', 1)
                ->where('section.settings.0.key', DriverLauncher::OPEN_MINUTES)
                ->where('resources.isServer', false)
                ->where('resources.containerCores', 4)
                ->where('resources.computer', 24 * 1024)
                ->where('resources.current', 14 * 1024)
                ->where('resources.calculated', 10 * 1024)
                ->where('resources.comfortable', 16 * 1024)
                ->where('resources.total.least', 6 * 1024)
                ->where('resources.total.most', 20 * 1024)
                ->where('resources.total.chosen', null)
                ->where('resources.commands.most', 4)
                ->where('resources.shortCommands.chosen', null)
                ->where('resources.shortCommands.most', 8)
                ->where('resources.shortPerLong', 2)
                ->where('resources.divisions.0.total', 6 * 1024)
                ->where('resources.counts.0.agents', 1)
                ->etc(),
        );
    }

    #[TestWith([14, 24, 8])]
    #[TestWith([60, 64, 16])]
    public function test_the_page_calculates_the_numbers_the_journal_works_with(int $docker, int $all, int $cores): void
    {
        $this->writeMachine($docker, $docker, $cores);

        $reports = $this->app->make(ReportedMemoryCache::class);
        $reports->record('actor', new ReportedMemory($all * MachineShares::GIGABYTE, isShort: false));

        $settings = $this->app->make(Settings::class);
        $memory = $settings->numberOf(MachineShares::AGENT_MEMORY);

        $numbers = [
            'agents' => $settings->numberOf(MachineShares::AGENTS_AT_ONCE),
            'commands' => $settings->numberOf(ProcessQueue::LIMIT),
        ];

        $this->actingOwner();

        $counts = $this->get(self::PAGE)->inertiaProps('resources.counts');
        $shown = array_find(array_reverse($counts), static fn (array $count): bool => $count['memory'] <= $memory);

        $this->assertSame($numbers, Arr::only($shown, array_keys($numbers)));
    }

    public function test_memory_in_use_shows_only_while_the_updater_reports(): void
    {
        $this->actingOwner();
        $this->writeUpdate('usage', "journal-app-1\t1.00%\t512MiB / 10GiB");
        $this->writeUpdate('reported', (string) now()->timestamp);

        $this->get(self::PAGE)->assertInertia(
            static fn (AssertableInertia $page) => $page->where('resources.servicesInUse', 512)->etc(),
        );

        $this->travel(2)->minutes();

        $this->get(self::PAGE)->assertInertia(
            static fn (AssertableInertia $page) => $page->where('resources.servicesInUse', null)->etc(),
        );
    }

    public function test_the_memory_of_the_agents_is_that_of_the_container_of_their_service_whatever_its_name(): void
    {
        $this->actingOwner();

        $state = "1\trunning\thealthy\t2026-12-15T02:33:51Z\t0";

        $this->writeUpdate('services', "/odd-1\tagent-docker\t{$state}\n/no-agent-docker-1\tapp\t{$state}");
        $this->writeUpdate('usage', "odd-1\t1.00%\t256MiB / 10GiB\nno-agent-docker-1\t1.00%\t512MiB / 10GiB");
        $this->writeUpdate('reported', (string) now()->timestamp);

        $this->get(self::PAGE)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('resources.agentsInUse', 256)
            ->where('resources.servicesInUse', 512)
            ->etc());
    }

    public function test_apply_stores_what_was_chosen_together_and_tells_the_updater_the_memory_of_agents(): void
    {
        $this->actingOwner();

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), [
                'total' => 12288,
                'agentMemory' => 4096,
                'agents' => 3,
                'commands' => null,
                'shortCommands' => null,
            ])
            ->assertRedirect(self::PAGE);

        $settings = $this->app->make(Settings::class);

        $this->assertSame(12288, $settings->numberOf(MachineShares::TOTAL));
        $this->assertSame(3, $settings->numberOf(MachineShares::AGENTS_AT_ONCE));
        $this->assertSame((string) (4 * MachineShares::GIGABYTE), trim((string) file_get_contents(
            "{$this->updates}/agent-memory",
        )));
        $this->assertSame(3, $this->storedChoices());
    }

    public function test_numbers_past_every_advised_end_are_stored_as_they_are(): void
    {
        $this->actingOwner();

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), [
                'total' => 23 * 1024,
                'agentMemory' => 64 * 1024,
                'agents' => 600,
                'commands' => 50,
                'shortCommands' => 70,
                'waitsForMemory' => false,
            ])
            ->assertRedirect(self::PAGE);

        $settings = $this->app->make(Settings::class);

        $this->assertSame(600, $settings->numberOf(MachineShares::AGENTS_AT_ONCE));
        $this->assertSame(50, $settings->numberOf(ProcessQueue::LIMIT));
        $this->assertSame(70, $settings->numberOf(ProcessQueue::SHORT_LIMIT));
        $this->assertFalse($settings->isOn(ProcessQueue::WAITS_FOR_MEMORY));

        $this->get(self::PAGE)->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('resources.agentMemory.chosen', 64 * 1024)
                ->where('resources.commands.chosen', 50)
                ->where('resources.shortCommands.chosen', 70)
                ->where('resources.waitsForMemory', false)
                ->etc(),
        );

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), [...self::CALCULATED, 'waitsForMemory' => true])
            ->assertRedirect(self::PAGE);

        $this->assertTrue($settings->isOn(ProcessQueue::WAITS_FOR_MEMORY));
    }

    public function test_back_to_calculated_removes_what_was_chosen(): void
    {
        $this->actingOwner();

        $address = route('settings.resources.apply');

        $this->from(self::PAGE)->post($address, [...self::CALCULATED, 'agents' => 2])->assertRedirect();
        $this->from(self::PAGE)->post($address, self::CALCULATED)->assertRedirect();

        $this->assertSame(0, $this->storedChoices());
    }

    public function test_a_new_total_restarts_docker_once_the_machine_can_and_the_bar_follows_it_until_it_is_cancelled(): void
    {
        $this->actingOwner();
        $this->writeUpdate('docker-app', 'orbstack');
        $this->writeUpdate('docker-projects', "journal\nwebshop");

        $this->get(self::PAGE)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('resources.canResizeDocker', true)
                ->where('resources.projects', ['journal', 'webshop'])
                ->where('updateBar', null)
                ->etc(),
        );

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), self::CALCULATED)
            ->assertRedirect(self::PAGE);

        $this->assertSame('10240', trim((string) file_get_contents("{$this->updates}/docker-memory")));

        $bar = $this->get(self::PAGE)->inertiaProps('updateBar');

        $this->assertSame('working', $bar['status']);
        $this->assertSame('14 → 10 GB', $bar['detail']);

        $this->from(self::PAGE)->post($bar['action']['href'])->assertRedirect(self::PAGE);

        $this->assertFileDoesNotExist("{$this->updates}/docker-memory");
        $this->assertFileExists("{$this->updates}/docker-memory-cancel");
    }

    public function test_a_restart_that_failed_says_what_docker_still_has_and_can_be_tried_again(): void
    {
        $this->actingOwner();
        $this->writeUpdate('docker-app', 'orbstack');

        $now = time();
        $this->writeUpdate('docker-resize', "state=failed\nfrom=14336\nto=10240\nstarted={$now}\nbeat={$now}");

        $bar = $this->get(self::PAGE)->inertiaProps('updateBar');

        $this->assertSame(['failed', 'Still 14 GB'], [$bar['status'], $bar['detail']]);

        $this->from(self::PAGE)->post($bar['action']['href'])->assertRedirect(self::PAGE);

        $this->assertFileExists("{$this->updates}/docker-memory");
    }

    public function test_only_an_owner_applies_and_no_number_is_out_of_reach(): void
    {
        $this->withExceptionHandling();

        $address = route('settings.resources.apply');

        $this->actor();
        $this->post($address, self::CALCULATED)->assertNotFound();

        $this->actingOwner();
        $this->from(self::PAGE)->post($address, [...self::CALCULATED, 'agents' => 0])->assertSessionHasErrors('agents');
    }

    /**
     * Writes a file of the updates folder, as the script on the machine does.
     */
    private function writeUpdate(string $name, string $text): void
    {
        $files = $this->app->make(Filesystem::class);

        $files->ensureDirectoryExists($this->updates);
        $files->put("{$this->updates}/{$name}", $text.PHP_EOL);
    }

    /**
     * How many of the sliders have a value of the user.
     */
    private function storedChoices(): int
    {
        return SettingValue::query()->whereIn('key', [
            MachineShares::TOTAL,
            MachineShares::AGENT_MEMORY,
            MachineShares::AGENTS_AT_ONCE,
            ProcessQueue::LIMIT,
            ProcessQueue::SHORT_LIMIT,
        ])->count();
    }
}
