<?php

declare(strict_types=1);

namespace Tests\States;

use App\Events\Sessions\AgentProjectAssigned;
use App\States\AgentState;
use App\States\ProjectFolderState;
use App\States\StartPayloads\ProjectFolderStart;
use App\States\States;
use App\Values\StackTarget;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The project folder state on the real engine: after a switch it shows the agent the folder its commands run in
 * until a tool ends, follows a later switch of its own agent, and never waits on the agent.
 */
#[TestsState(ProjectFolderState::class)]
final class ProjectFolderStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string FOLDER = '/projects/01m7y41pesrb3jvbxmhd5ssfer';

    private const string LATER_PROJECT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string LATER_FOLDER = '/projects/books';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_the_folder_is_shown_until_a_tool_ends(): void
    {
        $this->journal
            ->pushState('Writer', $this->folderState())
            ->stateOn('Writer', $this->folderState(), fn (StateHandle $folder) => $folder
                ->toolFinished('ls', fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_later_switch_of_its_agent_shows_the_new_folder(): void
    {
        $agentId = $this->journal->agentCalled('Writer')->id;

        $this->journal
            ->pushState('Writer', $this->folderState())
            ->stateOn('Writer', $this->folderState(), fn (StateHandle $folder) => $folder
                ->event(
                    new AgentProjectAssigned($agentId, self::LATER_PROJECT, 'owner', self::LATER_FOLDER),
                    fn (StateAssert $state) => $state->where('folder', self::LATER_FOLDER)->isLive(),
                )
                ->event(
                    new AgentProjectAssigned('another-agent', '01m7y41pesrb3jvbxmhd5ssfet', 'owner', '/projects/atlas'),
                    fn (StateAssert $state) => $state->where('folder', self::LATER_FOLDER),
                ));
    }

    private function folderState(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');

        return $this->app->make(States::class)->makeAs(
            ProjectFolderState::class,
            new ProjectFolderStart(new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id), self::FOLDER),
        );
    }
}
