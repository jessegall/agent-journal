<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\Models\Message;
use Tests\Fixtures\Communication\ReaderActionPolicy;
use Tests\TestCase;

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

    /**
     * @param  array<string, ReaderAction>  $actionsByName
     */
    private function readersDo(ReaderAction $otherwise, array $actionsByName = []): void
    {
        $actions = [];

        foreach ($actionsByName as $name => $action) {
            $actions[$this->journal->actorCalled($name)->text()] = $action;
        }

        $this->app->instance(MessageReaderPolicy::class, new ReaderActionPolicy($otherwise, $actions));
    }

    private function read(string $name): void
    {
        $this->journal->actAs($name)->run(new ReadMessageCommand($this->message->inbox_id, $this->message->id));
    }
}
