<?php

declare(strict_types=1);

namespace Tests\States;

use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\States\ReadMessageState;
use App\States\StartPayloads\InboxReading;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

#[TestsState(ReadMessageState::class)]
final class ReadMessageStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'messages', 'message_reads', 'message_handlings', 'inbox_members'];

    public function test_reading_waits_for_the_agents_unread_message(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reader = $this->journal->agentCalled('Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $reader->id));

        $this->journal->assertNoFrame('Planner', $reading);
        $id = $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Plan the release.'));
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($id));
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state
            ->steps([], fn (StateAssert $frame) => $frame->isFinished()));
    }
}
