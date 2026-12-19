<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;

#[Tests(ReplyToNotice::class)]
final class ReplyToNoticeTest extends EngineTestCase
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

        $this->dispatch(
            new CreateAgentCommand(
                $agent->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $messages = $this->messagesIn($inbox->id);

        $this->assertCount(1, $messages);
        $this->assertSame($agent->actorId(), $messages[0]->actorId);
        $this->assertSame('apple', $messages[0]->body);
        $this->assertTrue($messages[0]->repliesToMessageId->isEmpty());
    }
}
