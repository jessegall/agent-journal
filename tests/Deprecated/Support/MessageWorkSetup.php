<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use Tests\Deprecated\TestCase;

/**
 * The scene of a message handling test: the owner posts into an inbox it shares with two agents, and the reader
 * policy the test sets decides what each reader does.
 *
 * @mixin TestCase
 */
trait MessageWorkSetup
{
    private Message $message;

    private function postToTeam(): void
    {
        $this->journal->owner()->agent('Planner')->agent('Reviewer')->agent('Stranger');
        $members = array_map($this->journal->actorCalled(...), ['Owner', 'Planner', 'Reviewer']);
        $inbox = Inbox::query()->findOrFail($this->journal->run(new OpenInboxCommand($members, 'Team'))->get()->id);
        $this->message = $this->journal->postMessage('Owner', $inbox, 'Who takes the build?');
    }

    private function read(string $name): void
    {
        $this->journal->actAs($name)->run(new ReadMessageCommand($this->message->inbox_id, $this->message->id));
    }
}
