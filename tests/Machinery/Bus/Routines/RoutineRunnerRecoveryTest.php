<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus\Routines;

use App\Bus\Routines\Action;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\AsyncActionDispatcher;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\ReadRoutineEntry;
use App\Bus\Routines\ReceiptKey;
use App\Bus\Routines\RequestDescription;
use App\Bus\Routines\RoutineHistory;
use App\Bus\Routines\RoutineReceiptStore;
use App\Bus\Routines\RoutineRecord;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\Routines\RoutineRunner;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\RoutineUpdateDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Bus\Routines\ReleaseSlot;
use Tests\Fixtures\Bus\Routines\SlotFixture;
use Tests\Fixtures\Bus\Routines\SlotInterrupted;
use Tests\Fixtures\Bus\Routines\SlotNotice;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(RoutineRunner::class)]
final class RoutineRunnerRecoveryTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [
        'workflows', 'workflow_history', 'routine_updates', 'routine_attempts', 'routine_command_receipts',
    ];

    public function test_interrupted_update_delivery_replays_each_stream_and_caught_timeout(): void
    {
        $fixture = $this->fixture();
        $run = $fixture->ready('wait-for-slot');
        $runner = $this->app->make(RoutineRunner::class);
        $this->journal->travelTo(CarbonImmutable::now()->startOfSecond());
        $runner->resume($run->id);

        $this->journal->travelTo(CarbonImmutable::now()->addDay());
        $runner->resume($run->id);
        $this->assertDatabaseCount('workflow_history', 1);

        $this->accept($run, 'relevant', true);
        $this->accept($run, 'irrelevant', false);
        $this->accept($run, 'relevant', true);

        $this->assertThrows(fn () => $runner->resume($run->id), SlotInterrupted::class);
        $this->assertCount(1, $fixture->checks);
        $this->assertDatabaseCount('routine_updates', 2);
        $this->assertDatabaseHas('routine_updates', ['message_key' => 'relevant', 'status' => 'settled', 'reply->value' => true]);
        $this->assertDatabaseHas('routine_updates', ['message_key' => 'irrelevant', 'status' => 'delivering']);

        $runner->resume($run->id);
        $this->assertCount(1, $fixture->checks);
        $this->assertCount(1, $fixture->descriptions);
        $this->assertDatabaseHas('workflow_history', ['id' => $fixture->checks[0]->entryId, 'position' => 0]);
        $this->assertDatabaseHas('workflow_history', ['id' => $fixture->descriptions[0]->entryId, 'position' => 0]);
        $this->assertDatabaseHas('routine_updates', ['message_key' => 'irrelevant', 'status' => 'settled', 'reply->value' => false]);

        $this->journal->travelTo(CarbonImmutable::now()->addSeconds(5));
        $runner->resume($run->id);
        $this->assertDatabaseHas('workflow_history', ['stream' => 'main', 'position' => 1, 'failure_code' => 'timeout']);
        $this->assertDatabaseHas('workflows', ['id' => $run->id, 'status' => RoutineStatus::Completed->value, 'result->value' => 'expired']);
        $this->assertCount(2, $fixture->checks);
        $this->assertCount(1, $fixture->descriptions);
    }

    public function test_a_rollback_removes_a_false_receipt_and_its_ready_run(): void
    {
        $fixture = $this->fixture();
        $waiting = $fixture->ready();
        $position = new HistoryPosition($waiting->id, HistoryPosition::MAIN, 0);
        $command = new RoutineType('slot-available', 1);
        $request = new RequestDescription($command, ['slot' => 'A']);
        $history = $this->app->make(RoutineHistory::class);
        $entry = $history->matchOrAppend($position, $request);

        DB::beginTransaction();

        try {
            $pending = RoutineRun::prepare($waiting->routine_type, 'slot:rollback', ['slot' => 'A']);
            $identity = new ActionIdentity($entry->id, ActionDirection::Forward);
            $key = new ReceiptKey($identity, $command);
            $this->app->make(RoutineReceiptStore::class)->put($key, ['bool'], false);
            $this->assertDatabaseHas('routine_command_receipts', ['entry_id' => $entry->id, 'result->value' => false]);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('routine_command_receipts', 0);
        $this->assertDatabaseMissing('workflows', ['id' => $pending->id]);
    }

    public function test_lost_enqueue_late_send_and_dependent_cleanup(): void
    {
        $fixture = $this->fixture();
        $run = $fixture->ready('read-slow-slot');
        $runner = $this->app->make(RoutineRunner::class);
        $this->journal->travelTo(CarbonImmutable::now()->startOfSecond());
        $runner->resume($run->id);
        $this->assertDatabaseHas('routine_attempts', ['dispatch_state' => 'ready', 'send_state' => 'unsent']);
        $position = new HistoryPosition($run->id, HistoryPosition::MAIN, 0);
        $reader = RoutineRecord::reader(ReadRoutineEntry::class, $position);
        $entry = $reader->read()->get();

        $fixture->holdSend(function (ActionIdentity $identity) use ($runner, $run): void {
            $this->journal->travelTo(CarbonImmutable::now()->addSeconds(5));
            $runner->resume($run->id);
            $history = $this->app->make(RoutineHistory::class);
            $cleanup = new Action(new ReleaseSlot($identity));
            $this->assertFalse($history->canSend($cleanup));
            $this->assertDatabaseHas('workflows', ['id' => $run->id, 'result->value' => 'expired']);
        });

        $actions = $this->app->make(AsyncActionDispatcher::class);
        $actions->work($run->id, $entry->id, 1);
        $actions->work($run->id, $entry->id, 1);
        $this->assertCount(1, $fixture->slowChecks);
        $this->assertDatabaseHas('routine_attempts', ['entry_id' => $entry->id, 'send_state' => 'reconciled']);
        $this->assertDatabaseHas('workflow_history', ['id' => $entry->id, 'failure_code' => 'timeout', 'inverse_type' => 'slot-available']);
        $history = $this->app->make(RoutineHistory::class);
        $this->assertTrue($history->canSend(new Action(new ReleaseSlot(new ActionIdentity($entry->id, ActionDirection::Forward)))));
    }

    public function test_a_failed_routine_runs_its_concrete_inverses_newest_first(): void
    {
        $fixture = $this->fixture();
        $run = $fixture->ready('undo-slot');
        $this->app->make(RoutineRunner::class)->resume($run->id);

        $this->assertCount(2, $fixture->slowChecks);
        $this->assertCount(2, $fixture->checks);
        $this->assertSame(ActionDirection::Undo, $fixture->checks[0]->direction);
        $this->assertSame(ActionDirection::Undo, $fixture->checks[1]->direction);
        $this->assertSame($fixture->slowChecks[1]->entryId, $fixture->checks[0]->entryId);
        $this->assertSame($fixture->slowChecks[0]->entryId, $fixture->checks[1]->entryId);
        $this->assertDatabaseHas('workflows', ['id' => $run->id, 'status' => 'failed', 'failure->code' => 'routine_failed']);
    }

    private function fixture(): SlotFixture
    {
        $this->app->singleton(SlotFixture::class);
        $fixture = $this->app->make(SlotFixture::class);
        $fixture->registerWaits($this->app->make(RoutineRegistry::class));

        return $fixture;
    }

    private function accept(RoutineRun $run, string $key, bool $isRelevant): void
    {
        $notice = SlotNotice::from(['slot' => 'A', 'isRelevant' => $isRelevant]);
        $type = new RoutineType('observe', 1);
        $this->app->make(RoutineUpdateDelivery::class)->accept($run, $key, $type, $notice);
    }
}
