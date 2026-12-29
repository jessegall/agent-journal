<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Shell\ProcessQueue;
use App\Http\Controllers\Settings\ApplyResourcesController;
use Illuminate\Filesystem\Filesystem;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(ApplyResourcesController::class)]
final class ApplyResourcesControllerTest extends EngineTestCase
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
            "{$this->updates}/requests/agent-memory",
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
                'waitsForProcessor' => false,
            ])
            ->assertRedirect(self::PAGE);

        $settings = $this->app->make(Settings::class);

        $this->assertSame(600, $settings->numberOf(MachineShares::AGENTS_AT_ONCE));
        $this->assertSame(50, $settings->numberOf(ProcessQueue::LIMIT));
        $this->assertSame(70, $settings->numberOf(ProcessQueue::SHORT_LIMIT));
        $this->assertFalse($settings->isOn(ProcessQueue::WAITS_FOR_MEMORY));
        $this->assertFalse($settings->isOn(ProcessQueue::WAITS_FOR_PROCESSOR));

        $this->get(self::PAGE)->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('resources.agentMemory.chosen', 64 * 1024)
                ->where('resources.commands.chosen', 50)
                ->where('resources.shortCommands.chosen', 70)
                ->where('resources.waitsForMemory', false)
                ->where('resources.waitsForProcessor', false)
                ->etc(),
        );

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), [...self::CALCULATED, 'waitsForMemory' => true, 'waitsForProcessor' => true])
            ->assertRedirect(self::PAGE);

        $this->assertTrue($settings->isOn(ProcessQueue::WAITS_FOR_MEMORY));
        $this->assertTrue($settings->isOn(ProcessQueue::WAITS_FOR_PROCESSOR));
    }

    public function test_agents_without_a_limit_are_stored_as_such_and_the_other_numbers_need_one(): void
    {
        $this->withExceptionHandling();

        $this->actingOwner();

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), [...self::CALCULATED, 'agents' => MachineShares::NO_LIMIT])
            ->assertSessionHasNoErrors();

        $chosen = $this->app->make(Settings::class)->numberOf(MachineShares::AGENTS_AT_ONCE);

        $this->assertSame(MachineShares::NO_LIMIT, $chosen);

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), [...self::CALCULATED, 'commands' => 0])
            ->assertSessionHasErrors('commands');
    }

    public function test_back_to_calculated_removes_what_was_chosen(): void
    {
        $this->actingOwner();

        $address = route('settings.resources.apply');

        $this->from(self::PAGE)->post($address, [...self::CALCULATED, 'agents' => 2])->assertRedirect();
        $this->from(self::PAGE)->post($address, self::CALCULATED)->assertRedirect();

        $this->assertSame(0, $this->storedChoices());
    }

    public function test_only_an_owner_applies_and_no_number_is_out_of_reach(): void
    {
        $this->withExceptionHandling();

        $address = route('settings.resources.apply');

        $this->actor();
        $this->post($address, self::CALCULATED)->assertNotFound();

        $this->actingOwner();
        $this->from(self::PAGE)
            ->post($address, [...self::CALCULATED, 'agents' => -1])
            ->assertSessionHasErrors('agents');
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
