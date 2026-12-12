<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Listeners\ReplyToNewMessage;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(ReplyToNewMessage::class)]
final class ReplyToNewMessageTest extends EngineTestCase
{
    public function test_an_agent_in_the_inbox_replies_a_message(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');
        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));
        $user = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsStore::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);

        $question = $inboxes->createMessage($user, $inbox->id, CreateMessageData::from(['body' => 'Reply with exactly the word: apple']));

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentActor->getKey(),
            'body' => 'apple',
            'replies_to_message_id' => $question->id,
        ]);

        $this->assertDatabaseHas('agent_sessions', [
            'actor_id' => $agentActor->getKey(),
            'driver' => StreamJsonDriver::key(),
        ]);

        $this->assertSame([], $inboxes->unreadMessageIdsOf($inbox->id, $agentActor));
    }

    public function test_an_agent_replying_a_reply_gets_the_replied_message_as_a_quote(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-reply.jsonl');
        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));
        $user = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsStore::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user]);
        $replied = $inboxes->createMessage($user, $inbox->id, CreateMessageData::from(['body' => 'Which fruit?']));
        $inboxes->addMember($inbox->id, $agentActor);

        $reply = CreateMessageData::from(['body' => 'Reply with exactly the word: apple']);
        $inboxes->createReply($user, $inbox->id, $replied->id, $reply);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentActor->getKey(),
            'body' => 'apple',
        ]);
    }
}
