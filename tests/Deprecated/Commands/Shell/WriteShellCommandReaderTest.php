<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Records\Enums\RecordRole;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Deprecated\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Data\RecordRule;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Exceptions\ShellCommandUnclassified;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent writes the reader of a program its project classified; a program nobody classified gets none.
 */
#[TestsCommand(WriteShellCommandReaderCommand::class)]
final class WriteShellCommandReaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_classified_program_keeps_the_reader_it_was_given(): void
    {
        $agentId = $this->journal->localAgentId('agent-1');
        $this->journal->runAsAgentId(
            $agentId,
            new ClassifyShellCommandCommand(program: 'acme-check', group: ShellCommandGroup::Inspection, projectSelectionKey: ProjectSelection::all()->key()),
        );

        $localAgentId = $this->journal->localAgentId('agent-1');
        $this->journal->runAsAgentId(
            $localAgentId,
            new WriteShellCommandReaderCommand(program: 'acme-check', reader: $this->reader()),
        );

        $classification = ShellCommandClassification::query()->acrossProjects()->where('program', 'acme-check')->sole();
        $this->assertEquals($this->reader(), $classification->reader);
    }

    public function test_a_program_the_project_did_not_classify_gets_no_reader(): void
    {
        $write = fn () => $this->journal->runAsAgentId(
            $this->journal->localAgentId('agent-1'),
            new WriteShellCommandReaderCommand(program: 'acme-check', reader: $this->reader()),
        );

        $this->assertThrows($write, ShellCommandUnclassified::class);
    }

    private function reader(): ReaderDefinition
    {
        return new ReaderDefinition([RecordRule::of(RecordRole::Summary, '{failed:int} failed')], [], null, 'failed');
    }
}
