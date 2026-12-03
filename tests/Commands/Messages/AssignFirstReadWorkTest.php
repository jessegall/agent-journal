<?php

declare(strict_types=1);

namespace Tests\Commands\Messages;

use App\Messages\Commands\AssignFirstReadWork\AssignFirstReadWorkCommand;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\MessageHandling;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A reader's profile decides what its first read leads to: a user only reads and no work starts; a replying agent
 * takes part and its grant is delivered once, so reading again starts nothing more.
 */
#[TestsCommand(AssignFirstReadWorkCommand::class)]
final class AssignFirstReadWorkTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['messages', 'message_reads', 'message_handlings'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
    }

    public function test_a_user_reads_and_no_work_starts(): void
    {
        $message = $this->journal->postMessage('Planner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Look.');

        $this->journal->actAs('Owner')->run(new ReadMessageCommand($message->id));

        $this->assertSame(0, MessageHandling::query()->count());
    }

    public function test_a_replying_agent_takes_part_and_its_grant_is_delivered_once(): void
    {
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Build it.');

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->id));
        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->id));

        $grant = MessageHandling::query()->sole();
        $this->assertFalse($grant->exclusive);
        $this->assertNotNull($grant->delivered_at);
    }
}
