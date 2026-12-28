<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Entries\AgentMessageStateReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentMessageStateReader::class)]
final class AgentMessageStateReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_a_working_chat_only_reads_the_subject_and_actor_of_its_run(): void
    {
        $agent = $this->newActor();
        $inbox = $this->openInbox('Work', [$this->actor(), $agent]);
        $this->startChatRun($agent, $inbox->id);
        $reader = $this->app->make(AgentMessageStateReader::class);

        $show = function () use ($reader, $inbox): void {
            $state = $reader->stateOf($inbox->id)->get();

            $this->assertSame($inbox->id, $state->inboxId);
            $this->assertTrue($state->isWorking);
        };
        $queries = $this->queriesOn('driver_runs', $show);

        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('select "actor_id", "subject" from "driver_runs"', $queries[0]);
    }
}
