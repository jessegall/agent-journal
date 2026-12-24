<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Events\SubagentMessageCreated;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordSubagentMessageCommand::class)]
final class RecordSubagentMessageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;

    public function test_what_the_two_wrote_is_kept_and_told_with_what_the_agent_works_on(): void
    {
        $host = $this->host();
        $token = DriverRun::hashOf('token');
        $open = new CreateDriverRunCommand(
            $host->actorId,
            '7',
            $token,
            TerminalDriver::class,
            workingFolder: new Some('/project'),
        );
        $runId = $this->dispatch($open)->id;
        $child = $this->startedChildOf($host, $runId);

        $this->writeFile($runId, '/project/notes.txt');
        $this->recordEvents();

        $words = SubagentWords::ending(new Some('Ten routes.'));
        $message = $this->dispatch(new RecordSubagentMessageCommand($child->id, $words, 'inbox:7'));

        $this->assertSame([SubagentMessageType::Report, 'Ten routes.', 1], [
            $message->type,
            $message->body->get(),
            $message->changedFiles,
        ]);

        $this->assertRaised(
            SubagentMessageCreated::class,
            static fn (SubagentMessageCreated $created): bool => $created->agentId === $child->id
                && $created->parentActorId === $host->actorId
                && $created->subject === 'inbox:7',
        );
    }

    public function test_a_report_counts_the_changed_files_without_reading_the_tools_used(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $command = new RecordSubagentMessageCommand(
            $child->id,
            SubagentWords::ending(new Some('Ten routes.')),
            'inbox:7',
        );

        $reads = $this->queriesOn('driver_run_hook_calls', fn (): mixed => $this->dispatch($command));

        $toolReads = array_filter(
            $reads,
            static fn (string $sql): bool => str_starts_with($sql, 'select * from "driver_run_hook_calls"'),
        );

        $this->assertSame([], $toolReads);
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
