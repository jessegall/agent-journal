<?php

declare(strict_types=1);

namespace Tests\Commands\Messages;

use App\Messages\Commands\GrantMessageWork\GrantMessageWorkCommand;
use App\Messages\Enums\ReaderAction;
use App\Messages\Events\MessageHandlingGranted;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use Illuminate\Support\Facades\Event;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\MessageWorkSetup;
use Tests\TestCase;

/**
 * Every participating reader of a message gets its own grant, once; a reader whose policy answers another action, or
 * who has not read the message, gets nothing.
 */
#[TestsCommand(GrantMessageWorkCommand::class)]
final class GrantMessageWorkTest extends TestCase
{
    use CommitsHookRecords;
    use MessageWorkSetup;

    private const array TABLES = ['messages', 'message_reads', 'message_handlings'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->postToTeam();
    }

    public function test_every_participating_reader_gets_one_grant(): void
    {
        $this->readersDo(ReaderAction::Participate);
        Event::fake([MessageHandlingGranted::class]);
        $this->read('Planner');
        $this->read('Reviewer');

        $replies = [$this->handle('Planner'), $this->handle('Reviewer'), $this->handle('Planner')];

        $this->assertSame([true, true, true], $replies);
        Event::assertDispatchedTimes(MessageHandlingGranted::class, 2);
        $this->assertSame(2, Message::query()->findOrFail($this->message->id)->handling_revision);
    }

    public function test_a_reader_whose_policy_only_observes_or_who_never_read_gets_nothing(): void
    {
        $this->readersDo(ReaderAction::Participate, ['Planner' => ReaderAction::Observe]);
        $this->read('Planner');

        $this->assertSame([false, false], [$this->handle('Planner'), $this->handle('Reviewer')]);
        $this->assertSame(0, MessageHandling::query()->count());
    }

    private function handle(string $name): bool
    {
        return $this->journal->actAs($name)->run(new GrantMessageWorkCommand($this->message->inbox_id, $this->message->id))->get();
    }
}
