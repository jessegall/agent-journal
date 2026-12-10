<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\EventUnitLifecycle;
use App\Deprecated\Bus\Exceptions\CommandTransactionMismatch;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Bus\RequestKey;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand;
use Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced;
use Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;
use Tests\Deprecated\Support\Bus\RunsModuleCommands;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * An attempt finishes to quiet before it seals: then() work runs in order before the commit, a failed queued or caught
 * child fails the root, the next attempt starts empty, an unenlisted transaction is refused before any write, and a
 * replayed receipt gives no fact again.
 */
#[TestsMachinery(EventUnitLifecycle::class)]
final class EventUnitLifecycleAttemptFinishTest extends TestCase
{
    use RunsModuleCommands;

    private const array TABLES = [];

    private const string KEY = '01JD8X0G9M3QZ6V4K2ATTEMPT1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
    }

    public function test_late_commands_join_the_queue_in_order_and_run_before_the_commit(): void
    {
        $this->bus()->run(new QueueNotesCommand('root', ['first', 'second']));

        $this->assertSame(['root', 'first', 'second'], $this->texts());
    }

    public function test_a_late_command_that_fails_rolls_the_root_back(): void
    {
        $this->assertThrows(
            fn () => $this->bus()->run(new QueueNotesCommand('root', ['first', 'second'], failsLast: true)),
            NoteWorkFailed::class,
        );

        $this->assertSame([], $this->texts());
    }

    public function test_a_caught_child_failure_still_fails_the_root(): void
    {
        $this->assertThrows(fn () => $this->bus()->run(new CatchNoteCommand('root')), EventUnitRefused::class);

        $this->assertSame([], $this->texts());
    }

    public function test_a_new_attempt_starts_with_empty_queues(): void
    {
        $later = 'one later';
        $this->bus()->run(new QueueNotesCommand('one', [$later]));
        $this->bus()->run(new QueueNotesCommand('two', []));

        $this->assertSame(['one', $later, 'two'], $this->texts());
    }

    public function test_an_unenlisted_external_transaction_is_refused_before_any_write(): void
    {
        $database = $this->app->make(ConnectionInterface::class);

        $database->transaction(fn () => $this->assertThrows(
            fn () => $this->bus()->run(new QueueNotesCommand('outside', [])),
            CommandTransactionMismatch::class,
        ));

        $this->assertSame([], $this->texts());
    }

    public function test_a_replayed_receipt_yields_no_new_fact(): void
    {
        Event::fake([DispatchResultProduced::class]);
        $this->app->make(RequestKey::class)->set(self::KEY);

        $this->bus()->run(new RunCommandPairCommand('red'));
        $this->bus()->run(new RunCommandPairCommand('red'));

        Event::assertDispatchedTimes(DispatchResultProduced::class, 2);
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }

    /**
     * @return list<string>
     */
    private function texts(): array
    {
        return array_values(array_map(strval(...), NoteCommandRecord::query()->withoutAudit()
            ->orderBy('id')
            ->pluck('text')
            ->all()));
    }
}
