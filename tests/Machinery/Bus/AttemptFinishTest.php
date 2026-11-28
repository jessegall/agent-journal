<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\Contracts\CommandBus;
use App\Bus\EventUnitLifecycle;
use App\Bus\Exceptions\EventUnitRefused;
use Illuminate\Database\ConnectionInterface;
use Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Support\Bus\RunsModuleCommands;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * An attempt finishes to quiet before it seals: work declared with then() joins its queue in order and runs before the
 * commit, a queued child that fails rolls the root back, a caught child failure still fails the root, and the next
 * attempt starts with empty queues.
 */
#[TestsMachinery(EventUnitLifecycle::class)]
final class AttemptFinishTest extends TestCase
{
    use RunsModuleCommands;

    private const array TABLES = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->installCommandModules();
        $this->journal->actAsUserId(TestIds::of(1));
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
        $this->bus()->run(new QueueNotesCommand('one', ['one later']));
        $this->bus()->run(new QueueNotesCommand('two', []));

        $this->assertSame(['one', 'one later', 'two'], $this->texts());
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
        return array_values(array_map(strval(...), $this->app->make(ConnectionInterface::class)
            ->table('module_command_rows')
            ->whereNot('text', 'like', 'audit %')
            ->orderBy('id')
            ->pluck('text')
            ->all()));
    }
}
