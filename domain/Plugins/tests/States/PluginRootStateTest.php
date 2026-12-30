<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\States;

use App\Engine\Options\None;
use App\Engine\States\WakeLine;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Events\CopiedToolRan;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\States\PluginRootState;
use Domain\Plugins\Tests\Support\DrivesEditingAgent;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PluginRootState::class)]
final class PluginRootStateTest extends EngineTestCase
{
    use DrivesEditingAgent;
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
            'checks' => [[
                'id' => 'style',
                'paths' => ['src/**/*.php'],
            ]],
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

    public function test_the_answer_of_a_tool_that_ran_on_a_sent_copy_wakes_its_caller_only(): void
    {
        $state = $this->app->make(PluginRootState::class);

        $state->actorId = $this->agent->actorId();

        $mine = new CopiedToolRan('process', $this->agent->actorId(), 'clean');
        $others = new CopiedToolRan('process', 'someone-else', 'clean');

        $this->assertEquals(
            [new WakeLine('plugin-copy:process', 'clean')],
            iterator_to_array($state->onCopiedToolRan($mine), false),
        );

        $this->assertSame([], iterator_to_array($state->onCopiedToolRan($others), false));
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

    public function test_an_edit_of_a_file_no_check_reads_starts_no_run_and_leaves_the_result_that_waits(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->endRun($run, CheckRunState::Passed, 0);
        $this->edit('README.md');

        $this->assertStringContainsString($run->id, $this->afterTool()->context->getOrElse(''));
        $this->assertCount(1, $this->scheduledRuns($this->release->pluginId));
    }

    /**
     * The owner narrows the checks to the patterns and sets when they run.
     *
     * @param  list<string>  $patterns
     * @param  CheckRuns  $runs
     */
    private function changeSettings(array $patterns, CheckRuns $runs): void
    {
        $this->choice = $this->choiceWithSettings($this->owner, $this->choice, $patterns, $runs);
    }
}
