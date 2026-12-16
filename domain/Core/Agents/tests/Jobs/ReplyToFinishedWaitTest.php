<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToFinishedWait;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;

#[Tests(ReplyToFinishedWait::class)]
final class ReplyToFinishedWaitTest extends EngineTestCase
{
    use ResolvesMessages;

    /**
     * The words the recorded program was given.
     */
    private const string NOTICE = 'Reply with exactly the word: apple';

    public function test_the_agents_turn_on_the_notice_ends_with_a_new_message_in_the_inbox(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));

        $user = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agent]);

        $this->app->call([new ReplyToFinishedWait($agent->getKey(), $inbox->id, self::NOTICE), 'handle']);

        $messages = $this->messagesIn($inbox->id);

        $this->assertCount(1, $messages);
        $this->assertSame($agent->getKey(), $messages[0]->actor_id);
        $this->assertSame('apple', $messages[0]->body);
        $this->assertTrue($messages[0]->replies_to_message_id->isEmpty());
    }
}
