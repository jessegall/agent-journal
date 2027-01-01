<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CompleteBrief\CompleteBriefCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Events\BriefCompleted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\UnansweredMessageSource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;
use Tests\Support\Journal\ActingAs;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(CompleteBriefCommand::class)]
final class CompleteBriefTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsInbox;

    public function test_a_record_is_the_whole_report_and_is_filed_once(): void
    {
        $this->actor();

        [$parent, $child, $briefId, $inboxId] = $this->childWithABrief();
        $complete = new CompleteBriefCommand($briefId, self::loan(), 1);
        $required = $this->app->make(RequiredGoals::class);

        $owedBefore = $required->of($child->actorId());

        $this->journal->dispatched([
            new ActingAs($child, $complete),
            new ActingAs($child, $complete),
        ], static function (AssertableJournal $journal): void {
            $journal->assertRaised(BriefCompleted::class, times: 1);
        });

        $this->asActor($parent, fn (): mixed => $this->dispatch(
            new ReportStoppedWorkCommand($briefId, 'run', 'It stopped.', isInTurn: false),
        ));

        $work = AgentAssignment::query()->whereKey($briefId)->sole();

        $messages = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId));

        $this->assertCount(1, $owedBefore);
        $this->assertSame([], $required->of($child->actorId()));
        $this->assertSame([], $this->app->make(UnansweredMessageSource::class)->openWorkOf([$child->actorId()]));
        $this->assertTrue($work->isAnsweredWithRecord());
        $this->assertTrue($work->result()->isDefined());
        $this->assertTrue(AgentAssignment::query()->reported()->whereKey($briefId)->exists());
        $this->assertNotContains('It stopped.', array_column($messages->all(), 'body'));
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function winners(): array
    {
        return [
            'the record is filed first' => [true],
            'the stop is reported first' => [false],
        ];
    }

    #[DataProvider('winners')]
    #[WritesRecords('the other side writes the assignment on a connection of its own, as two workers do')]
    public function test_of_a_stop_report_and_a_record_filed_at_once_one_is_published(bool $isRecordFirst): void
    {
        $this->actor();
        [$parent, $child, $briefId, $inboxId] = $this->childWithABrief();
        $runId = DriverRun::query()->where('actor_id', $child->actorId())->latest('id')->sole()->id;
        $other = $isRecordFirst
            ? ['result_type' => 'made_up', 'result_id' => 'loan']
            : ['stopped_run_id' => $runId];
        $report = new ReportStoppedWorkCommand($briefId, $runId, 'It stopped.', isInTurn: true);
        $filing = new CompleteBriefCommand($briefId, self::loan(), 1);
        $published = 0;
        Event::listen(BriefCompleted::class, static function () use (&$published): void {
            $published++;
        });

        HookDatabase::invalidateMigrationDigest(DB::connection());
        DB::commit();

        try {
            $connection = DB::connectUsing('other_worker', DB::connection()->getConfig());
            $tries = 0;

            AgentAssignment::updating(static function () use (&$tries, $connection, $briefId, $other): void {
                if (++$tries === 1) {
                    $connection->table('agent_assignments')->where('id', $briefId)->update($other);
                }
            });

            $isRecordFirst
                ? $this->asActor($parent, fn (): mixed => $this->dispatch($report))
                : $this->asActor($child, fn (): mixed => $this->dispatch($filing));

            $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inboxId));

            $this->assertNotContains('It stopped.', array_column($messages->all(), 'body'));
            $this->assertSame(0, $published);
            $connection->disconnect();
        } finally {
            AgentAssignment::flushEventListeners();
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }
    }

    /**
     * @return array<string, array{string, int, bool}>
     */
    public static function refusedResults(): array
    {
        return [
            'another record' => ['another', 1, false],
            'another holder' => ['loan', 2, false],
            'another agent' => ['loan', 1, true],
        ];
    }

    #[DataProvider('refusedResults')]
    public function test_a_brief_not_given_about_the_record_is_not_found(string $id, int $revision, bool $isParent): void
    {
        $this->actor();

        [$parent, $child, $briefId] = $this->childWithABrief();
        $result = new RecordReference('made_up', $id);
        $filer = $isParent ? $parent : $child;

        $this->expectException(AgentRefused::class);

        $this->asActor($filer, fn (): mixed => $this->dispatch(new CompleteBriefCommand($briefId, $result, $revision)));
    }

    /**
     * The made-up record the brief is about.
     */
    private static function loan(): RecordReference
    {
        return new RecordReference('made_up', 'loan');
    }

    /**
     * A parent and a child agent that took its brief about the record, with the assignment and the chat.
     *
     * @return array{Actor, Actor, string, string}
     */
    private function childWithABrief(): array
    {
        $account = $this->codexAccount('Agents');
        $parent = $this->agentOn($account);
        $child = $this->agentOn($account);
        $inbox = $this->openInbox('Totals', [$parent, $child]);

        $this->workInRun($child, $inbox->id);

        $data = AssignmentReceiptData::new(
            InboxSubject::of('7'),
            hash('sha256', 'request'),
            hash('sha256', 'brief'),
            originType: 'made_up',
            originId: 'loan',
            originHolderRevision: 1,
        );

        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Check the receipts.', $data);
        $assignment = $this->asActor($parent, fn (): mixed => $this->dispatch($command));
        $read = new ReadMessagesCommand([$inbox->id], [$assignment->messageId => 1]);

        $this->asActor($child, fn (): mixed => $this->dispatch($read));

        return [$parent, $child, $assignment->id, $inbox->id];
    }
}
