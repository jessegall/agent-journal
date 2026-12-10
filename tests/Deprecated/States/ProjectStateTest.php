<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Projects\Events\ProjectRemovalRequested;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\ProjectState;
use App\Deprecated\States\StartPayloads\ProjectStart;
use App\Deprecated\States\StateBuilder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The project state on the real engine: it notifies the agent its folder at its next prompt until a saved
 * reply held the line, refuses a removal of its own project, lets another project's pass, and leaves the agent resting.
 */
#[TestsState(ProjectState::class)]
final class ProjectStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string OTHER_PROJECT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string FOLDER = '/projects/orchard';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_the_arrival_is_notified_once_the_reply_to_a_prompt_held_it(): void
    {
        $this->journal
            ->pushState('Writer', $this->projectState())
            ->stateOn('Writer', $this->projectState(), fn (StateHandle $project) => $project
                ->prompt(fn (StateAssert $state) => $state->where('lastNotifiedRevision', 3)->isLive()));
    }

    public function test_a_removal_of_its_project_is_refused_and_another_passes(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $removal = new ProjectRemovalRequested(self::PROJECT);
        $other = new ProjectRemovalRequested(self::OTHER_PROJECT);

        $this->journal
            ->pushState('Writer', $this->projectState())
            ->stateOn('Writer', $this->projectState(), fn (StateHandle $project) => $project
                ->event($removal, fn (StateAssert $state) => $state->isLive())
                ->event($other, fn (StateAssert $state) => $state->isLive()));

        $this->assertSame([$writer->id], $removal->blockingAgentIds());
        $this->assertSame([], $other->blockingAgentIds());
        $this->assertSame([$this->journal->sessionOf('Writer')->id], $other->repliedSessionIds());
    }

    private function projectState(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');

        return $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            self::PROJECT,
            self::FOLDER,
            3,
        ));
    }
}
