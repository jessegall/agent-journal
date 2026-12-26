<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\States\PluginCheckState;
use Domain\Plugins\States\PluginRootState;
use Domain\Plugins\Tests\Support\DrivesEditingAgent;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsStateEventDelivery;

#[StateTest(PluginRootState::class)]
#[StateTest(PluginCheckState::class)]
final class PluginCheckStateTest extends EngineTestCase
{
    use DrivesEditingAgent;
    use RecordsStateEventDelivery;
    use SeedsAccounts;
    use SeedsImportedReleases;
    use SeedsProfiles;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string OTHER_PROJECT = '01JPR0JECTBBBBBBBBBBBBBBBB';

    private User $owner;

    private PluginReleaseResource $release;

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
        $this->agent = $this->agentActor();
        $this->useImportedReleases($this->owner->actorId());
        $this->release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run'], [
            'checks' => [['id' => 'style', 'paths' => ['src/**/*.php']]],
        ]);

        $this->choice = $this->switchedOn($this->owner, $this->release, self::PROJECT);
        $this->changeSettings([], CheckRuns::AfterEdits);

        $this->workIn(self::PROJECT, $this->choice->checkoutId);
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

    public function test_an_edit_the_check_reads_schedules_one_advisory_run_on_the_agents_checkout(): void
    {
        $this->edit('README.md');

        $this->assertCount(0, $this->scheduledRuns($this->release->pluginId));

        $this->edit('src/Models/Task.php');

        $runs = $this->scheduledRuns($this->release->pluginId);

        $this->assertCount(1, $runs);
        $this->assertSame('style', $runs[0]->check_key);
        $this->assertSame($this->agent->actorId(), $runs[0]->actor_id);
    }

    public function test_a_release_with_a_checker_and_no_checks_of_its_own_checks_the_files_that_checker_needs(): void
    {
        $release = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run'], [
            'checker' => ['key' => 'example', 'files' => ['**/*.php']],
        ]);

        $this->choice = $this->switchedOn($this->owner, $release, self::OTHER_PROJECT);
        $this->changeSettings([], CheckRuns::AfterEdits);
        $this->moveTo(self::OTHER_PROJECT, $this->choice->checkoutId);

        $this->edit('README.md');

        $this->assertCount(0, $this->scheduledRuns($release->pluginId));

        $this->edit('src/Models/Task.php');

        $runs = $this->scheduledRuns($release->pluginId);

        $this->assertCount(1, $runs);
        $this->assertSame('example', $runs[0]->check_key);
    }

    public function test_an_edit_in_the_linked_folder_schedules_a_run_there_and_an_edit_in_a_checkout_does_not(): void
    {
        $this->asActor($this->owner, fn () => $this->dispatch(
            new SwitchPluginOnCommand(
                $this->release->pluginId,
                $this->release->id,
                self::PROJECT,
                $this->choice->grantRevision,
            ),
        ));

        $this->edit('src/One.php');

        $this->assertCount(0, $this->scheduledRuns($this->release->pluginId));

        $this->moveTo(self::PROJECT, new None());
        $this->edit('src/Two.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->assertTrue($run->checkout_id->isEmpty());

        $this->endRun($run, CheckRunState::Passed, 0);

        $this->assertStringContainsString($run->id, $this->afterTool()->context->getOrElse(''));
    }

    public function test_rapid_edits_while_a_run_is_under_way_give_one_new_run_and_only_its_result_is_told(): void
    {
        $this->edit('src/One.php');
        $this->edit('src/Two.php');
        $this->edit('src/Three.php');

        $first = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->assertFalse($this->afterTool()->context->isDefined());

        $this->endRun($first, CheckRunState::Findings, 2);

        $runs = $this->scheduledRuns($this->release->pluginId);

        $this->assertCount(2, $runs);
        $this->assertFalse($this->afterTool()->context->isDefined());

        $this->endRun($runs[1], CheckRunState::Findings, 3);

        $told = $this->afterTool()->context->getOrElse('');

        $this->assertStringContainsString($runs[1]->id, $told);
        $this->assertStringNotContainsString($first->id, $told);
        $this->assertFalse($this->afterTool()->context->isDefined());
    }

    public function test_a_result_that_arrives_late_for_an_older_run_is_not_told(): void
    {
        $this->edit('src/One.php');

        $first = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->edit('src/Two.php');
        $this->endRun($first, CheckRunState::Passed, 0);

        $second = $this->scheduledRuns($this->release->pluginId)[1];

        $this->endRun($first, CheckRunState::Findings, 4);

        $this->assertFalse($this->afterTool()->context->isDefined());

        $this->endRun($second, CheckRunState::Passed, 0);

        $this->assertStringContainsString($second->id, $this->afterTool()->context->getOrElse(''));
    }

    public function test_a_revoked_release_ends_the_wait_and_its_result_is_never_told(): void
    {
        $this->edit('src/One.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();
        $this->addUnrelatedCheck();
        $recipients = $this->recordStateEventDelivery(PluginReleaseRevoked::class);

        $this->asActor($this->owner, fn () => $this->dispatch(
            new RevokePluginReleaseCommand($this->release->pluginId, $this->release->id),
        ));
        $this->endRun($run, CheckRunState::Findings, 1);

        $this->assertFalse($this->afterTool()->context->isDefined());
        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    public function test_switching_off_a_plugin_reaches_only_actors_waiting_for_its_checks_in_the_project(): void
    {
        $this->edit('src/One.php');
        $this->addUnrelatedCheck();
        $recipients = $this->recordStateEventDelivery(ProjectPluginSwitched::class);
        $command = new SwitchPluginOffCommand($this->choice->pluginId, self::PROJECT, $this->choice->grantRevision);

        $this->asActor($this->owner, fn () => $this->dispatch($command));

        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    public function test_updating_the_project_plugin_reaches_only_actors_waiting_for_its_checks_in_the_project(): void
    {
        $this->edit('src/One.php');
        $this->addUnrelatedCheck();
        $next = $this->approvedImport($this->owner, '2.0.0', ['project.read', 'checks.run']);
        $data = UpdateProjectPluginData::new($next->digest, $this->choice->grantRevision);
        $command = new UpdateProjectPluginCommand($next->pluginId, $this->choice->id, $next->id, $data);
        $recipients = $this->recordStateEventDelivery(ProjectPluginUpdated::class);

        $this->asActor($this->owner, fn () => $this->dispatch($command));

        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    public function test_a_running_check_never_holds_a_stop_and_the_profile_still_holds_it_to_its_requirements(): void
    {
        $this->edit('src/One.php');

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);

        $profile = $this->profile(['requirements' => [['name' => 'Tests', 'command' => 'composer test']]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->actorId()));
        $this->edit('src/Two.php');

        $this->assertSame(HookDecision::Deny, $this->stop()->decision);
    }

    public function test_the_project_narrows_the_files_that_start_a_check_or_lets_checks_run_by_hand_only(): void
    {
        $this->changeSettings(['src/Models/**'], CheckRuns::AfterEdits);
        $this->edit('src/Http/Page.php');

        $this->assertCount(0, $this->scheduledRuns($this->release->pluginId));

        $this->edit('src/Models/Task.php');

        $this->assertCount(1, $this->scheduledRuns($this->release->pluginId));

        $this->changeSettings([], CheckRuns::Manual);
        $this->edit('src/Models/Project.php');

        $this->assertCount(1, $this->scheduledRuns($this->release->pluginId));
    }

    public function test_a_plugin_just_switched_on_checks_by_hand_only(): void
    {
        $other = $this->switchedOn($this->owner, $this->release, self::OTHER_PROJECT);

        $this->assertSame(CheckRuns::Manual, $other->checkRuns);
    }

    public function test_an_edit_reads_no_changes_while_no_plugin_checks_after_edits(): void
    {
        $this->changeSettings([], CheckRuns::Manual);

        $runs = $this->createMock(DriverRunStore::class);
        $runs->expects($this->never())->method('fileChangesOf');
        $this->app->instance(DriverRunStore::class, $runs);

        $this->edit('src/One.php');
    }

    /**
     * The owner narrows the checks to the patterns and sets when they run.
     *
     * @param  list<string>  $patterns
     */
    private function changeSettings(array $patterns, CheckRuns $runs): void
    {
        $this->choice = $this->choiceWithSettings($this->owner, $this->choice, $patterns, $runs);
    }

    /**
     * Gives another agent a check to wait for on a different plugin.
     */
    private function addUnrelatedCheck(): void
    {
        $firstActor = $this->agent;
        $release = $this->approvedImport($this->owner, '3.0.0', ['project.read', 'checks.run'], [
            'key' => 'other-plugin',
            'checks' => [['id' => 'style', 'paths' => ['src/**/*.php']]],
        ]);
        $choice = $this->switchedOn($this->owner, $release, self::OTHER_PROJECT);
        $choice = $this->choiceWithSettings($this->owner, $choice, [], CheckRuns::AfterEdits);
        $this->agent = $this->agentActor();
        $this->moveTo(self::OTHER_PROJECT, $choice->checkoutId);
        $this->edit('src/Other.php');
        $this->assertCount(1, $this->scheduledRuns($release->pluginId));

        $this->agent = $firstActor;
        $this->moveTo(self::PROJECT, $this->choice->checkoutId);
    }
}
