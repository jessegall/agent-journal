<?php

declare(strict_types=1);

namespace Tests\Commands\ShellRules;

use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Enums\ShellCommandGroup;
use App\Shell\Models\ShellCommandClassification;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent puts a program no rule knows into a group in its project; classifying it again moves it, and the project
 * then counts it as classified.
 */
#[TestsCommand(ClassifyShellCommandCommand::class)]
final class ClassifyShellCommandTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->placeBareAgentsInLocalProject();
    }

    public function test_the_program_is_classified_in_the_project_and_a_second_classification_moves_it(): void
    {
        $this->journal->runAsAgentId('agent-1', new ClassifyShellCommandCommand('acme-counter', ShellCommandGroup::Tool));
        $this->journal->runAsAgentId('agent-1', new ClassifyShellCommandCommand('acme-counter', ShellCommandGroup::Script));

        $classification = ShellCommandClassification::query()->acrossProjects()->where('program', 'acme-counter')->sole();
        $this->assertSame(ShellCommandGroup::Script, $classification->group);
    }
}
