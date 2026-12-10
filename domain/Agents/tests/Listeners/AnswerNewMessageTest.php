<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Listeners;

use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Listeners\AnswerNewMessage;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesDomain;

#[Tests(AnswerNewMessage::class)]
final class AnswerNewMessageTest extends EngineTestCase
{
    public function test_an_agent_in_the_inbox_answers_a_message(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json.jsonl');
        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));
        $person = $this->actor();
        $actors = $this->domain(ActorsDomain::class);
        $agentActor = $actors->findOrFail($actors->create($person)->id);
        $this->domain(AgentsDomain::class)->create($person, $agentActor, new CreateAgentData('Ada'));
        $inboxes = $this->domain(InboxesDomain::class);
        $inbox = $inboxes->create($person, new CreateInboxData('Talk'), [$person, $agentActor]);

        $question = $inboxes->createMessage($person, $inbox->id, new CreateMessageData('Reply with exactly the word: apple'));

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentActor->getKey(),
            'body' => 'apple',
            'answers_message_id' => $question->id,
        ]);
        $this->assertDatabaseHas('agent_sessions', ['actor_id' => $agentActor->getKey(), 'driver' => 'claude.stream-json']);
    }
}
