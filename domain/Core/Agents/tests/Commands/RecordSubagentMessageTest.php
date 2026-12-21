<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Events\SubagentMessageCreated;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordSubagentMessageCommand::class)]
final class RecordSubagentMessageTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_what_the_two_wrote_is_kept_and_told_with_what_the_agent_works_on(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $this->recordEvents();
        $this->travel(3)->minutes();

        $words = SubagentWords::ending(new Some('Ten routes.'));
        $message = $this->dispatch(new RecordSubagentMessageCommand($child->id, $words, 'inbox:7'));

        $this->assertSame([SubagentMessageType::Report, 'Ten routes.', 3], [
            $message->type,
            $message->body->get(),
            $message->minutes,
        ]);

        $this->assertRaised(
            SubagentMessageCreated::class,
            static fn (SubagentMessageCreated $created): bool => $created->agentId === $child->id
                && $created->parentActorId === $host->actorId
                && $created->subject === 'inbox:7',
        );
    }

    public function test_a_subagent_that_wrote_no_report_has_an_end(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $words = SubagentWords::ending(None::create());

        $message = $this->dispatch(new RecordSubagentMessageCommand($child->id, $words, 'inbox:7'));

        $this->assertSame(SubagentMessageType::End, $message->type);
        $this->assertTrue($message->body->isEmpty());
    }
}
