<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopySource;
use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\CleanUp\RetirementNotes;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\OpenWorkSource;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Jobs\DoneAgentRetirement;
use Domain\Core\Agents\Jobs\FreeAgentRetirement;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use LogicException;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\QueryPlans\QueryPlanGuard;
use Tests\Support\StandIns\StandInLauncher;

#[TestSubject(DoneAgentRetirement::class)]
final class DoneAgentRetirementTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $launcher = new StandInLauncher(static fn () => throw new LogicException('No driver starts in this test.'));

        $this->app->instance(DriverLauncher::class, $launcher);
    }

    public function test_a_child_goes_an_hour_after_its_agent_read_the_report(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->travel(61)->minutes();
        $this->assertStays($child);

        $this->read($parent, $inboxId, $reportId);
        $this->assertGoes($child);
    }

    public function test_one_that_reported_lately_or_got_new_work_stays(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(59)->minutes();
        $this->assertStays($child);

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'One route is missing.'));
        $this->travel(61)->minutes();
        $this->assertStays($child);
    }

    public function test_a_child_whose_run_ended_without_a_report_goes_after_a_day(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->read($child, $inboxId, $briefId);
        $this->endWithoutReport($child, $inboxId);

        $this->travel(23)->hours();
        $this->assertStays($child);

        $this->travel(2)->hours();

        $plans = new QueryPlanGuard();

        DB::listen(static function (QueryExecuted $query) use ($plans): void {
            if (str_contains($query->sql, 'order by "number" asc limit 10')) {
                $plans->check($query, __FILE__);
            }
        });

        $queries = $this->queriesOn('agents', fn () => $this->assertGoes($child));
        $selection = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"number" > ?'));

        $this->assertCount(1, $selection);
        $this->assertStringContainsString('order by "number" asc limit 10', array_first($selection));
        $this->assertSame([], $plans->failures());
    }

    public function test_an_unread_instruction_keeps_a_child_whose_run_ended_without_a_report(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->endWithoutReport($child, $inboxId);

        $this->travel(25)->hours();
        $this->assertStays($child);

        $this->read($child, $inboxId, $briefId);
        $this->assertGoes($child);
    }

    public function test_uncommitted_files_and_unmerged_commits_keep_the_copy_of_a_silent_child(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->read($child, $inboxId, $briefId);

        $this->endWithoutReport($child, $inboxId);

        $files = LooseFileReason::besides(['routes.php'], 1, [])->get();
        $commits = UnmergedCommitReason::of(['Add routes'], 1)->get();

        $copy = new class([$files, $commits]) implements AgentCopy
        {
            /**
             * @param  list<CleanUpReason>  $reasons
             */
            public function __construct(private readonly array $reasons) {}

            #[Override]
            public function blockers(array $lostFiles): array
            {
                return $this->reasons;
            }

            #[Override]
            public function remove(array $lostFiles): void
            {
                throw new LogicException('This copy must stay.');
            }

            #[Override]
            public function removeByForce(): void
            {
                throw new LogicException('This copy must stay.');
            }
        };

        $source = $this->createStub(AgentCopySource::class);

        $source->method('copyOf')->willReturn(new Some($copy));

        $this->addRetirementSource($source);

        $this->travel(25)->hours();
        $this->assertStays($child);

        $notes = $this->app->make(RetirementNotes::class)->forAgents([$child->id]);

        $this->assertSame([$child->id => 'loose_files,unmerged_commits'], $notes);
    }

    public function test_open_work_keeps_a_silent_child(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->read($child, $inboxId, $briefId);

        $this->endWithoutReport($child, $inboxId);

        $source = $this->createStub(OpenWorkSource::class);

        $source->method('actorIdsWithOpenWork')->willReturn([$child->actorId()]);

        $this->addRetirementSource($source);

        $this->travel(25)->hours();
        $this->assertStays($child);
    }

    public function test_one_that_is_kept_or_has_a_child_itself_stays(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(61)->minutes();

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: true)));
        $this->assertStays($child);

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: false)));

        $grandchild = $this->childOf($child);

        $this->assertStays($child);

        $this->dismissAfterReport($grandchild);
        $this->assertGoes($child);
    }

    public function test_an_agent_nobody_gave_work_stays_with_its_chat_however_long_it_is_quiet(): void
    {
        $user = $this->actor();
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();
        $chat = $this->inboxWith($user, $agent);

        $this->travel(1)->years();

        $this->app->call([new DoneAgentRetirement(), 'handle']);
        $this->app->call([new FreeAgentRetirement(), 'handle']);

        $this->assertFalse($agent->fresh()->is_dismissed);
        $this->assertFalse(Inbox::query()->findOrFail($chat->id)->is_archived);
    }

    public function test_with_the_setting_at_zero_none_goes(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(2)->days();

        $this->dispatch(new UpdateSettingCommand(DoneAgentRetirement::QUIET_MINUTES, 0));
        $this->assertStays($child);
    }

    /**
     * A parent and its child agent that wrote its report, with the ids of their inbox and of the report.
     *
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function reportedFamily(): array
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->read($child, $inboxId, $briefId);

        $reportId = $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));

        return [$parent, $child, $inboxId, $reportId];
    }

    private function read(Actor $reader, string $inboxId, string $messageId): void
    {
        $this->asActor($reader, fn () => $this->dispatch(new ReadMessagesCommand([$inboxId], [$messageId => 1])));
    }

    /**
     * Ends the child's run without sending anything in the assignment inbox.
     */
    private function endWithoutReport(AgentResource $child, string $inboxId): void
    {
        $this->openRun($child, $inboxId);

        $run = DriverRun::query()->sole();

        $this->dispatch(new EndDriverRunCommand($run->id));
    }

    /**
     * Adds the test's source of copies or open work to the running journal.
     */
    private function addRetirementSource(AgentCopySource|OpenWorkSource $source): void
    {
        $real = $this->app->make(Journal::class);
        $journal = $this->createStub(Journal::class);
        $added = new ClassSelection([new JournalClass($source::class, JournalClass::ENGINE)]);

        foreach (['domains', 'models', 'commands', 'tools', 'states', 'pages', 'dispatchers', 'classes'] as $list) {
            $journal->method($list)->willReturnCallback($real->{$list}(...));
        }

        $journal->method('extensions')->willReturn(ClassSelection::joined($real->extensions(), $added));

        $this->app->instance($source::class, $source);
        $this->app->instance(Journal::class, $journal);
    }

    private function assertStays(AgentResource $child): void
    {
        $this->assertFalse($this->isDismissedAfterRound($child));
    }

    private function assertGoes(AgentResource $child): void
    {
        $this->assertTrue($this->isDismissedAfterRound($child));
    }

    /**
     * Whether the child agent is out of the lists once the journal looked for those that are done.
     */
    private function isDismissedAfterRound(AgentResource $child): bool
    {
        $this->app->call([new DoneAgentRetirement(), 'handle']);

        return Agent::query()->findOrFail($child->id)->is_dismissed;
    }
}
