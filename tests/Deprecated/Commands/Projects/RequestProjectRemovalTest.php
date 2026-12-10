<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\RequestProjectRemoval\RequestProjectRemovalCommand;
use App\Deprecated\Projects\Exceptions\ProjectInUse;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\ProjectState;
use App\Deprecated\States\StartPayloads\ProjectStart;
use App\Deprecated\States\StateBuilder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * Asking before a project changes: a project nobody holds is allowed to change, and one an agent's project state holds is
 * refused with that agent named.
 */
#[TestsCommand(RequestProjectRemovalCommand::class)]
final class RequestProjectRemovalTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->project('Orchard');
    }

    public function test_a_project_nobody_holds_is_allowed_to_change(): void
    {
        $this->journal->asSystem(new RequestProjectRemovalCommand($this->journal->projectCalled('Orchard')->id));

        $this->addToAssertionCount(1);
    }

    public function test_a_project_an_agent_works_in_is_refused_with_its_name(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $state = $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            $this->journal->projectCalled('Orchard')->id,
            '/projects/orchard',
            0,
        ));
        $this->journal->pushState('Writer', $state);

        $this->assertThrows(
            fn () => $this->journal->asSystem(new RequestProjectRemovalCommand($this->journal->projectCalled('Orchard')->id)),
            fn (ProjectInUse $refusal) => $refusal->agentNames === ["{$writer->name} ({$writer->id})"],
        );
    }
}
