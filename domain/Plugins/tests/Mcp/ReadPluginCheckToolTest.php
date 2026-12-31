<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Mcp\Tools\ReadPluginCheckTool;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\DrivesEditingAgent;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Request;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadPluginCheckTool::class)]
final class ReadPluginCheckToolTest extends EngineTestCase
{
    use DrivesEditingAgent;
    use RunsPluginChecks;
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string CHILD_CHECKOUT = '01JSUBAGENTCHECKOUTAAAAAAA';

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
            'checks' => [[
                'id' => 'style',
                'paths' => ['src/**/*.php'],
            ]],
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

    public function test_the_owner_reads_a_failed_check_and_a_missing_check_is_refused(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->seedAsCommand(static fn (): bool => $run->failQueued('checker-failed'));

        $this->asActor($this->owner, static function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasNoErrors()
                ->assertSee('checker-failed');

            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => 'missing',
            ])
                ->assertHasErrors();
        });

        $this->asActor($this->agentActor(), static function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasErrors();
        });
    }

    public function test_an_ended_check_names_the_copy_it_read_and_what_it_found(): void
    {
        $this->scannerPrints(self::reportWithFinding(CheckRunState::Findings));

        $pluginId = $this->switchedOnPlugin(self::CAPTURED);
        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        $this->app->call([Queue::pushed(RunPluginCheck::class)->last(), 'handle']);

        JournalServer::tool(ReadPluginCheckTool::class, [
            'plugin' => $pluginId,
            'run' => $run->id,
        ])
            ->assertHasNoErrors()
            ->assertSee('line-width');
    }

    public function test_work_of_a_native_agent_is_checked_as_a_shared_checkout_without_naming_whose_edit(): void
    {
        $this->editByNativeAgent('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->assertSame(CheckoutScope::Shared, $run->checkout_scope);

        $this->asActor($this->owner, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasNoErrors()
                ->assertSee(__('plugins.checkout.shared'));
        });
    }

    public function test_an_own_run_names_its_checkout_and_a_separate_child_checkout_is_never_checked_instead(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->assertSame(CheckoutScope::Own, $run->checkout_scope);
        $this->assertTrue($run->checkout_id->isSameAs($this->choice->checkoutId));

        $this->asActor($this->agent, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasNoErrors()
                ->assertSee(__('plugins.checkout.own', ['checkout' => $this->choice->checkoutId->get()]));
        });

        $this->moveTo(self::PROJECT, new Some(self::CHILD_CHECKOUT));
        $this->edit('src/Other.php');

        $this->assertCount(1, $this->scheduledRuns($this->release->pluginId));
    }

    public function test_an_agent_reads_the_counts_and_the_findings_a_page_at_a_time(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $run->addFindings([...self::findingsIn('src/Models', 70), ...self::findingsIn('src/Http', 30)]);

        $first = $this->answerTo($run);
        $last = $this->answerTo($run, ['page' => 2]);

        $this->assertSame(100, $first['total']);
        $this->assertCount(50, $first['items']);

        $this->assertSame([
            'folder' => 'src/Models',
            'count' => 70,
        ], $first['byFolder'][0]);

        $this->assertSame([[
            'rule' => 'line-width',
            'count' => 100,
        ]], $first['byRule']);

        $this->assertStringContainsString('2', $first['more']);
        $this->assertCount(50, $last['items']);
        $this->assertNull($last['more']);
        $this->assertCount(100, $this->answerTo($run, ['page_size' => 5000])['items']);
    }

    public function test_an_agent_asks_only_for_the_findings_in_its_own_files_or_in_a_folder(): void
    {
        $this->edit('src/Models/File1.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $run->addFindings([...self::findingsIn('src/Models', 40), ...self::findingsIn('src/Http', 30)]);

        $mine = $this->answerTo($run, ['mine' => true]);

        $this->assertSame(70, $mine['total']);
        $this->assertSame(1, $mine['listed']);
        $this->assertSame(['src/Models/File1.php'], array_column($mine['items'], 'path'));
        $this->assertSame(30, $this->answerTo($run, ['paths' => ['./src/Http/']])['listed']);
        $this->assertSame(1, $this->answerTo($run, ['paths' => ['src/Http/File1.php']])['listed']);
        $this->assertSame(0, $this->answerTo($run, ['rule' => 'other'])['listed']);

        $this->assertSame(0, $this->answerTo($run, [
            'mine' => true,
            'paths' => ['src/Http'],
        ])['listed']);
    }

    public function test_an_agent_that_changed_nothing_finds_none_of_the_findings_its_own(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $run->addFindings(self::findingsIn('src/Models', 3));

        $this->assertSame(0, $this->answerTo($run, ['mine' => true])['listed']);
        $this->assertSame([], $this->answerTo($run, ['mine' => true])['items']);
    }

    public function test_an_agent_that_lost_access_before_the_summary_is_told_nothing_and_cannot_read_the_run(): void
    {
        $this->edit('src/Task.php');

        $run = $this->scheduledRuns($this->release->pluginId)->sole();

        $this->endRun($run, CheckRunState::Findings, 2);
        $this->moveTo('01JANOTHERPROJECTAAAAAAAAA', new Some('01JANOTHERCHECKOUTAAAAAAAA'));

        $this->assertFalse($this->afterTool()->context->isDefined());

        $this->asActor($this->agent, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasErrors();
        });

        $this->asActor($this->agentActor(), function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasErrors();
        });

        $this->asActor($this->owner, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $run->plugin_id,
                'run' => $run->id,
            ])
                ->assertHasNoErrors();
        });
    }

    /**
     * What the agent reads of the findings of the run.
     *
     * @param  PluginCheckRun  $run
     * @param  array<string, mixed>  $asked
     * @return array<string, mixed>
     */
    private function answerTo(PluginCheckRun $run, array $asked = []): array
    {
        $request = new Request([
            'plugin' => $run->plugin_id,
            'run' => $run->id,
            ...$asked,
        ]);

        return $this->asActor($this->agent, function () use ($request): array {
            $response = $this->app->make(ReadPluginCheckTool::class)->handle($request);

            return json_decode((string) $response->content(), true)['findings'];
        });
    }

    /**
     * So many findings, each in a file of its own in the folder.
     *
     * @param  string  $folder
     * @param  int  $count
     * @return list<ReportedFinding>
     */
    private static function findingsIn(string $folder, int $count): array
    {
        return array_map(static fn (int $number): ReportedFinding => new ReportedFinding(
            'line-width',
            "{$folder}/File{$number}.php",
            3,
        ), range(1, $count));
    }
}
