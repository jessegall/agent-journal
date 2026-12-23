<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Mcp\Tools\ReadPluginCheckTool;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Support\ResultRecipients;
use Domain\Plugins\Tests\Support\DrivesEditingAgent;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ResultRecipients::class)]
#[Tests(ReadPluginCheckTool::class)]
final class PluginCheckAttributionTest extends EngineTestCase
{
    use DrivesEditingAgent;
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    private const string SUBAGENT_CHECKOUT = '01JSUBAGENTCHECKOUTAAAAAAA';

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
        $this->release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], [
            'checks' => [['id' => 'style', 'paths' => ['src/**/*.php']]],
        ]);
        $choice = $this->switchedOn($this->owner, $this->release, self::PROJECT);
        $this->choice = $this->choiceWithSettings($this->owner, $choice, [], CheckRuns::AfterEdits);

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

    public function test_work_of_a_native_subagent_is_checked_as_a_shared_checkout_without_naming_whose_edit(): void
    {
        $this->editByNativeSubagent('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->assertSame(CheckoutScope::Shared, $run->checkout_scope);

        $this->asActor($this->owner, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, ['plugin' => $run->plugin_id, 'run' => $run->id])
                ->assertHasNoErrors()
                ->assertSee(__('plugins.checkout.shared'));
        });
    }

    public function test_an_own_run_names_its_checkout_and_a_separate_subagent_checkout_is_never_checked_instead(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->assertSame(CheckoutScope::Own, $run->checkout_scope);
        $this->assertTrue($run->checkout_id->isSameAs($this->choice->checkoutId));

        $this->asActor($this->agent, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, ['plugin' => $run->plugin_id, 'run' => $run->id])
                ->assertHasNoErrors()
                ->assertSee(__('plugins.checkout.own', ['checkout' => $this->choice->checkoutId->get()]));
        });

        $this->moveTo(self::PROJECT, new Some(self::SUBAGENT_CHECKOUT));
        $this->edit('src/Other.php');

        $this->assertCount(1, $this->scheduledRuns($this->release->pluginId));
    }

    public function test_an_agent_that_lost_access_before_the_summary_is_told_nothing_and_cannot_read_the_run(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->endRun($run, CheckRunState::Findings, 2);
        $this->moveTo('01JANOTHERPROJECTAAAAAAAAA', new Some('01JANOTHERCHECKOUTAAAAAAAA'));

        $this->assertFalse($this->afterTool()->context->isDefined());

        $this->asActor($this->agent, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, ['plugin' => $run->plugin_id, 'run' => $run->id])
                ->assertHasErrors();
        });
        $this->asActor($this->agentActor(), function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, ['plugin' => $run->plugin_id, 'run' => $run->id])
                ->assertHasErrors();
        });
        $this->asActor($this->owner, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, ['plugin' => $run->plugin_id, 'run' => $run->id])
                ->assertHasNoErrors();
        });
    }
}
