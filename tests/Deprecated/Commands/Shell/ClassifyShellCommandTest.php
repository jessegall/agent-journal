<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent puts a program no rule knows into a group in its project, or in none when it works in scratch;
 * classifying it again moves it, and the project then counts it as classified.
 */
#[TestsCommand(ClassifyShellCommandCommand::class)]
final class ClassifyShellCommandTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_program_is_classified_in_the_project_and_a_second_classification_moves_it(): void
    {
        $agentId = $this->journal->localAgentId('agent-1');
        $this->journal->runAsAgentId(
            $agentId,
            new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        );
        $localAgentId = $this->journal->localAgentId('agent-1');
        $this->journal->runAsAgentId(
            $localAgentId,
            new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Script, projectSelectionKey: ProjectSelection::all()->key()),
        );

        $classification = ShellCommandClassification::query()->acrossProjects()->where(
            'program',
            'acme-counter',
        )->sole();
        $this->assertSame(ShellCommandGroup::Script, $classification->group);
    }

    public function test_an_agent_working_in_scratch_classifies_into_no_project(): void
    {
        $this->journal->scratchStart('Scratch');

        $this->journal->run(new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()));
        $this->journal->run(new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Script, projectSelectionKey: ProjectSelection::all()->key()));

        $classification = ShellCommandClassification::query()->acrossProjects()->where(
            'program',
            'acme-counter',
        )->sole();
        $this->assertNull($classification->project_id);
        $this->assertSame(ShellCommandGroup::Script, $classification->group);
    }
}
