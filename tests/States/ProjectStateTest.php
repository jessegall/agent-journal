<?php

declare(strict_types=1);

namespace Tests\States;

use App\Agents\Enums\ProjectAccess;
use App\Connections\Events\ProjectRemovalRequested;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The project state on the real engine: it notifies the agent its folder and access at its next prompt until a saved
 * reply held the line, refuses a removal of its own project, lets another project's pass, and leaves the agent resting.
 */
#[TestsState(ProjectState::class)]
final class ProjectStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string OTHER_PROJECT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string FOLDER = '/projects/orchard';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_the_arrival_is_told_once_the_reply_to_a_prompt_held_it(): void
    {
        $this->journal
            ->pushState('Writer', $this->projectState())
            ->stateOn('Writer', $this->projectState(), fn (StateHandle $project) => $project
                ->prompt(fn (StateAssert $state) => $state->where('lastToldRevision', 3)->isLive()));
    }

    public function test_a_removal_of_its_own_project_is_refused_and_another_passes(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $own = new ProjectRemovalRequested(self::PROJECT);
        $other = new ProjectRemovalRequested(self::OTHER_PROJECT);

        $this->journal
            ->pushState('Writer', $this->projectState())
            ->stateOn('Writer', $this->projectState(), fn (StateHandle $project) => $project
                ->event($own, fn (StateAssert $state) => $state->isLive())
                ->event($other, fn (StateAssert $state) => $state->isLive()));

        $this->assertSame([$writer->id], $own->blockingAgentIds());
        $this->assertSame([], $other->blockingAgentIds());
        $this->assertSame([$this->journal->sessionOf('Writer')->id], $other->answeredSessionIds());
    }

    private function projectState(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');

        return $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            self::PROJECT,
            self::FOLDER,
            ProjectAccess::ReadOnly,
            3,
        ));
    }
}
