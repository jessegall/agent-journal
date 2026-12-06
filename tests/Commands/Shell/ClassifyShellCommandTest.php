<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Enums\ShellCommandGroup;
use App\Shell\Models\ShellCommandClassification;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent puts a program no rule knows into a group in its project, or in none when it works in scratch;
 * classifying it again moves it, and the project then counts it as classified.
 */
#[TestsCommand(ClassifyShellCommandCommand::class)]
final class ClassifyShellCommandTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->putBareAgentsInLocalProject();
    }

    public function test_the_program_is_classified_in_the_project_and_a_second_classification_moves_it(): void
    {
        $this->journal->runAsAgentId(
            'agent-1',
            new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Tool),
        );
        $this->journal->runAsAgentId(
            'agent-1',
            new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Script),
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

        $this->journal->run(new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Tool));
        $this->journal->run(new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Script));

        $classification = ShellCommandClassification::query()->acrossProjects()->where(
            'program',
            'acme-counter',
        )->sole();
        $this->assertNull($classification->project_id);
        $this->assertSame(ShellCommandGroup::Script, $classification->group);
    }
}
