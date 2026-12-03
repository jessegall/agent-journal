<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Project\ProjectService;
use App\States\Data\StackTarget;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StateBuilder;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * Asking before a project changes: a project nobody holds is allowed to change, and one an agent's project state holds is
 * refused with that agent named.
 */
#[TestsMachinery(ProjectService::class)]
final class ProjectServiceTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_a_project_nobody_holds_is_allowed_to_change(): void
    {
        $this->app->make(ProjectService::class)->ask(new ProjectRemovalRequested(self::PROJECT));

        $this->addToAssertionCount(1);
    }

    public function test_a_project_an_agent_works_in_is_refused_with_its_name(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->pushState('Writer', $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            self::PROJECT,
            '/projects/orchard',
            ProjectAccess::ReadOnly,
            0,
        )));

        $this->assertThrows(
            fn () => $this->app->make(ProjectService::class)->ask(new ProjectRemovalRequested(self::PROJECT)),
            fn (ProjectInUse $refusal) => $refusal->agentNames === ["{$writer->name} ({$writer->id})"],
        );
    }
}
