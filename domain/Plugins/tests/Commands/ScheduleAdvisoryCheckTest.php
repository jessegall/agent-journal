<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\ScheduleAdvisoryCheck\ScheduleAdvisoryCheckCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScheduleAdvisoryCheckCommand::class)]
final class ScheduleAdvisoryCheckTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private User $owner;

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->actor();

        $this->owner = $this->journalOwner();

        $this->useImportedReleases($this->owner->actorId());

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], [
            'checks' => [[
                'id' => 'style',
                'paths' => ['src/**/*.php'],
            ]],
        ]);

        $this->choice = $this->switchedOn($this->owner, $release, self::PROJECT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_the_run_keeps_its_chosen_id_is_queued_after_the_commit_and_replaces_the_earlier_one(): void
    {
        $agent = $this->agentActor();
        $firstId = strtolower((string) Str::ulid());
        $secondId = strtolower((string) Str::ulid());

        $this->asActor($agent, fn () => $this->schedule($firstId, 'style', $this->choice->grantRevision));
        $this->asActor($agent, fn () => $this->schedule($secondId, 'style', $this->choice->grantRevision));

        $plugin = Plugin::query()->findOrFail($this->choice->pluginId);
        $first = $plugin->checkRuns()->findOrFail($firstId);
        $second = $plugin->checkRuns()->findOrFail($secondId);

        $this->assertSame(CheckRunState::Cancelled, $first->state);
        $this->assertSame(CheckRunState::Queued, $second->state);
        $this->assertSame(CheckTrigger::Edits, $second->trigger);
        $this->assertTrue($second->checkout_id->isSameAs($this->choice->checkoutId));
        $this->assertSame(ProcessStatus::Stopped, $this->processOf($first)->status);
        $this->assertSame(ProcessStatus::Running, $this->processOf($second)->status);
        Queue::assertPushed(RunPluginCheck::class, 2);

        Queue::assertPushed(
            RunPluginCheck::class,
            static fn (RunPluginCheck $check): bool => $check->connection === 'checks',
        );
    }

    public function test_an_unknown_check_an_older_grant_or_a_plugin_switched_off_schedules_nothing(): void
    {
        $agent = $this->agentActor();
        $revision = $this->choice->grantRevision;

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->schedule((string) Str::ulid(), 'other', $revision)),
            PluginRefused::class,
        );

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->schedule((string) Str::ulid(), 'style', $revision - 1)),
            PluginRefused::class,
        );

        $this->asActor($this->owner, fn () => $this->dispatch(
            new SwitchPluginOffCommand($this->choice->pluginId, self::PROJECT, $revision),
        ));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->schedule((string) Str::ulid(), 'style', $revision + 1)),
            PluginRefused::class,
        );

        $this->assertSame(0, Plugin::query()->findOrFail($this->choice->pluginId)->checkRuns()->forChecks()->count());
    }

    /**
     * The process the run waits in the line as.
     */
    private function processOf(PluginCheckRun $run): Process
    {
        return Process::query()->forWork(CheckLine::workOf($run))->sole();
    }

    /**
     * Schedules the check under the id on the grant revision, as the signed-in agent.
     */
    private function schedule(string $runId, string $checkKey, int $revision): mixed
    {
        $data = ScheduleAdvisoryCheckData::new(
            $runId,
            self::PROJECT,
            $checkKey,
            $revision,
            CheckoutScope::Own,
            $this->choice->checkoutId,
        );

        return $this->dispatch(new ScheduleAdvisoryCheckCommand($this->choice->pluginId, $data));
    }
}
