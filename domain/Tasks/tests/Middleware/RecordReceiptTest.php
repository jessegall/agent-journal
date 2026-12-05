<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Middleware;

use App\Access\Contracts\OperationRepository;
use App\Actors\ActorReference;
use App\Assignments\Commands\AssignRecord\AssignRecordCommand;
use App\Bus\CommandMiddleware\RecordReceipt;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\RequestKeyMissing;
use App\Bus\RequestKey;
use App\Http\Middleware\Web\ReadIdempotencyKey;
use App\Records\Models\AssignmentRecord;
use App\Shell\Enums\ReceiptStatus;
use App\Shell\Exceptions\RequestKeyExpired;
use App\Shell\Models\ShellReceipt;
use App\Skills\Exceptions\RequestKeyConflict;
use App\Support\Assign\AssigneeIdentity;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\Bus\RunsModuleCommands;
use Tests\Support\ClearsStartRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A keyed write runs once per actor's key: a repeat answers from the receipt, a changed payload conflicts, a keyless
 * command that needs one and an expired key are refused. A nested command has a receipt only by its partition, keyed
 * by its members, never its title, and the request's key stays as it was.
 */
#[TestsMiddleware(RecordReceipt::class)]
final class RecordReceiptTest extends TestCase
{
    use ClearsStartRecords;
    use RunsModuleCommands;

    /**
     * The tables these tests commit to, emptied around each test.
     */
    private const array TABLES = [];

    private const string KEY = '01JD8X0G9M3QZ6V4K2RECEIPT1';

    private const string KEY_RETAINEDREQUESTKEY = '01JD8X0G9M3QZ6V4K2RETAINED1';

    private const string KEY_OWNERRECEIPT = '01JD8X0G9M3QZ6V4K2OWNERKEY1';

    private TestStart $start;

    /**
     * The domains these tests use beside core.
     */
    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(TasksDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
    }

    public function test_a_write_with_a_key_runs_once_and_a_repeat_returns_its_result_without_the_handler(): void
    {
        $this->prepareCommandReceipt();
        $bus = $this->app->make(CommandBus::class);

        $first = $bus->run(new WriteNoteCommand('once'));
        $repeat = $bus->run(new WriteNoteCommand('once'));

        $this->assertSame($first, $repeat);
        $this->assertSame(1, $this->recordCount());

        $this->assertSame(
            ReceiptStatus::Completed,
            $this->app->make(OperationRepository::class)->operation(self::KEY)->status,
        );
    }

    public function test_a_repeatable_read_assignment_is_recorded_and_replayed(): void
    {
        $this->prepareCommandReceipt();
        $task = Task::factory()->create(['title' => 'Keyed']);
        $bus = $this->app->make(CommandBus::class);
        $command = new AssignRecordCommand($task->assignmentIdentity(), AssigneeIdentity::of($this->start->agent));

        $first = $bus->run($command);
        $repeat = $bus->run($command);

        $this->assertEquals($first, $repeat);
        $this->assertSame(1, AssignmentRecord::query()->count());
    }

    public function test_another_session_of_the_same_actor_gets_the_same_reply(): void
    {
        $this->prepareRetainedRequestKey();
        $first = $this->retainAs(1, 10, 'once');
        $again = $this->retainAs(1, 11, 'once');

        $this->assertSame($first, $again);
        $records = $this->app->make(ConnectionInterface::class)->table('module_command_rows')->where('text', 'once');
        $this->assertSame(1, $records->count());
    }

    public function test_another_actor_with_the_same_key_runs_its_command(): void
    {
        $this->prepareRetainedRequestKey();
        $first = $this->retainAs(1, 10, 'mine');
        $other = $this->retainAs(2, 20, 'mine');

        $this->assertNotSame($first, $other);
    }

    public function test_a_changed_payload_under_the_key_conflicts(): void
    {
        $this->prepareRetainedRequestKey();
        $this->retainAs(1, 10, 'first');

        $this->expectException(RequestKeyConflict::class);

        $this->retainAs(1, 11, 'second');
    }

    public function test_after_30_days_the_key_is_refused_and_its_receipt_is_kept(): void
    {
        $this->prepareRetainedRequestKey();
        $this->retainAs(1, 10, 'old');
        $this->travel(31)->days();

        $this->assertThrows(fn () => $this->retainAs(1, 11, 'old'), RequestKeyExpired::class);
        $this->assertNull(ShellReceipt::query()->withoutGlobalScopes()->sole()->refuses_until);
    }

    public function test_a_call_without_a_key_is_refused(): void
    {
        $this->prepareRetainedRequestKey();
        $this->journal->actAsAgentIds(TestIds::of(1), TestIds::of(10));

        $this->expectException(RequestKeyMissing::class);

        $this->app->make(CommandBus::class)->run(new RetainNoteCommand('no key'));
    }

    private function retainAs(int $agentIdNumber, int $sessionIdNumber, string $text): int
    {
        $agentId = TestIds::of($agentIdNumber);
        $sessionId = TestIds::of($sessionIdNumber);
        $this->app->forgetScopedInstances();
        $this->journal->actAsAgentIds($agentId, $sessionId);
        $this->app->make(RequestKey::class)->set(self::KEY_RETAINEDREQUESTKEY);

        return $this->app->make(CommandBus::class)->run(new RetainNoteCommand($text));
    }

    public function test_an_owner_call_with_a_key_runs_once_and_its_repeat_returns_the_same_result(): void
    {
        $this->prepareOwnerReceipt();
        $this->app->make(RequestKey::class)->set(self::KEY_OWNERRECEIPT);
        $bus = $this->app->make(CommandBus::class);

        $first = $bus->run(new KeepNoteCommand('once'));
        $repeat = $bus->run(new KeepNoteCommand('once'));

        $this->assertSame($first, $repeat);
        $this->assertSame(1, $this->recordCount());
        $receipt = ShellReceipt::query()->sole();
        $this->assertSame('user', $receipt->author_type);
        $this->assertNull($receipt->session_id);
        $this->assertSame(KeepNoteCommand::class, $receipt->command);
    }

    public function test_a_changed_payload_under_the_same_key_conflicts(): void
    {
        $this->prepareOwnerReceipt();
        $this->app->make(RequestKey::class)->set(self::KEY_OWNERRECEIPT);
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new KeepNoteCommand('first'));

        $this->assertThrows(fn () => $bus->run(new KeepNoteCommand('changed')), RequestKeyConflict::class);
        $this->assertSame(1, $this->recordCount());
    }

    public function test_a_command_that_requires_a_key_is_refused_without_one(): void
    {
        $this->prepareOwnerReceipt();

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(new KeepNoteCommand('keyless')),
            RequestKeyMissing::class,
        );

        $this->assertSame(0, $this->recordCount());
        $this->assertSame(0, ShellReceipt::query()->count());
    }

    public function test_a_key_past_its_retention_is_refused_and_not_run_again(): void
    {
        $this->prepareOwnerReceipt();
        $this->app->make(RequestKey::class)->set(self::KEY_OWNERRECEIPT);
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new KeepNoteCommand('kept'));

        $this->travel(32)->days();

        $this->assertThrows(fn () => $bus->run(new KeepNoteCommand('kept')), RequestKeyExpired::class);
        $this->assertThrows(fn () => $bus->run(new KeepNoteCommand('another')), RequestKeyExpired::class);
        $this->assertSame(1, $this->recordCount());
    }

    public function test_the_prune_expires_a_receipt_past_its_retention_and_removes_it_past_its_removal_time(): void
    {
        $this->prepareOwnerReceipt();
        $this->app->make(RequestKey::class)->set(self::KEY_OWNERRECEIPT);
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new KeepNoteCommand('kept'));

        $this->travel(32)->days();
        $this->prune();

        $receipt = ShellReceipt::query()->sole();
        $this->assertSame(ReceiptStatus::Expired, $receipt->status);
        $this->assertNull($receipt->result);
        $this->assertThrows(fn () => $bus->run(new KeepNoteCommand('kept')), RequestKeyExpired::class);

        $this->travel(334)->days();
        $this->prune();

        $this->assertSame(0, ShellReceipt::query()->count());
    }

    public function test_a_receipt_without_a_declared_retention_is_removed_after_thirty_days(): void
    {
        $this->prepareOwnerReceipt();
        $this->app->make(RequestKey::class)->set(self::KEY_OWNERRECEIPT);
        $this->app->make(CommandBus::class)->run(new WriteNoteCommand('standard'));

        $this->travel(31)->days();
        $this->prune();

        $this->assertSame(0, ShellReceipt::query()->count());
    }

    public function test_the_same_key_of_a_user_and_an_agent_names_two_writes(): void
    {
        $this->prepareOwnerReceipt();
        $this->app->make(RequestKey::class)->set(self::KEY_OWNERRECEIPT);
        $this->app->make(CommandBus::class)->run(new WriteNoteCommand('user'));

        $start = $this->journal->signedStart('Main agent', 'agent');
        $this->journal->actAsAgentIds($start->agent->id, $start->session->id);
        $this->app->make(CommandBus::class)->run(new WriteNoteCommand('agent'));

        $this->assertSame(2, $this->recordCount());
        $this->assertSame(1, ShellReceipt::query()->count());
        $this->assertSame($start->session->id, ShellReceipt::query()->sole()->session_id);
    }

    public function test_the_idempotency_key_header_keys_the_request(): void
    {
        $this->prepareOwnerReceipt();
        $request = Request::create('/sharing', 'POST');
        $request->headers->set('Idempotency-Key', self::KEY_OWNERRECEIPT);

        $keys = $this->app->make(RequestKey::class);
        $seen = null;

        $this->app->make(ReadIdempotencyKey::class)->handle($request, function () use ($keys, &$seen): Response {
            $seen = $keys->key();

            return new Response();
        });

        $this->assertSame(self::KEY_OWNERRECEIPT, $seen);
        $this->assertNull($keys->key());
    }

    private function prune(): void
    {
        $this->assertSame(0, $this->app->make(Kernel::class)->call('bus:prune-receipts'));
    }

    /**
     * The setup the ShellReceipt cases share.
     */
    public function test_a_normal_nested_call_has_no_receipt_alone(): void
    {
        $this->prepareCommandReceipt();

        $this->app->make(CommandBus::class)->run(new CopyNoteCommand('nested'));

        $this->assertSame(
            [CopyNoteCommand::class],
            ShellReceipt::query()->withoutGlobalScopes()->pluck('command')->all(),
        );
    }

    public function test_a_partition_has_its_key_and_the_request_key_stays(): void
    {
        $this->prepareCommandReceipt();

        $this->app->make(CommandBus::class)->run(new CapacityNoteCommand($this->members(), 'Room'));

        $receipt = ShellReceipt::query()->withoutGlobalScopes()->sole();
        $this->assertNotSame(self::KEY, $receipt->request_key);
        $this->assertSame(self::KEY, $this->app->make(RequestKey::class)->key());
    }

    public function test_a_replay_keeps_its_receipt_and_the_same_members_with_another_title_share_the_partition(): void
    {
        $this->prepareCommandReceipt();
        $bus = $this->app->make(CommandBus::class);

        $first = $bus->run(new CapacityNoteCommand($this->members(), 'Room'));
        $replay = $bus->run(new CapacityNoteCommand($this->members(), 'Room'));

        $this->assertSame([$first, 1], [$replay, $this->recordCount()]);

        $this->assertThrows(
            fn () => $bus->run(new CapacityNoteCommand($this->members(), 'Renamed')),
            RequestKeyConflict::class,
        );
    }

    public function test_two_partitions_of_one_request_keep_distinct_receipts(): void
    {
        $this->prepareCommandReceipt();
        $other = [ActorReference::forAgent($this->start->agent->id)];

        $rooms = $this->app->make(CommandBus::class)->run(new TwoRoomsNoteCommand($this->members(), $other));

        $this->assertCount(2, array_unique($rooms));

        $this->assertSame(
            2,
            ShellReceipt::query()->withoutGlobalScopes()->where('command', CapacityNoteCommand::class)->count(),
        );
    }

    /**
     * @return list<ActorReference>
     */
    private function members(): array
    {
        return [
            ActorReference::forUser(TestIds::of(1)),
            ActorReference::forAgent($this->start->agent->id),
        ];
    }

    private function prepareCommandReceipt(): void
    {
        $this->installCommandModules();
        $this->start = $this->journal->signedStart('Main agent', 'agent');
        $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id);
        $this->app->make(RequestKey::class)->set(self::KEY);

        $this->beforeApplicationDestroyed(function (): void {
            $database = $this->app->make(ConnectionInterface::class);

            foreach ([
                'shell_receipts',
                'assignments',
                'tasks',
                'session_tokens',
                'agent_sessions',
                'agents',
            ] as $table) {
                $database->table($table)->delete();
            }
        });
    }

    /**
     * The setup the RetainedRequestKey cases share.
     */
    private function prepareRetainedRequestKey(): void
    {
        $this->installCommandModules();

        $this->beforeApplicationDestroyed(function (): void {
            $database = $this->app->make(ConnectionInterface::class);

            foreach ([
                'shell_receipts',
                'module_command_rows',
            ] as $table) {
                $database->table($table)->delete();
            }
        });
    }

    /**
     * The setup the OwnerReceipt cases share.
     */
    private function prepareOwnerReceipt(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestIds::of(1));
    }
}
