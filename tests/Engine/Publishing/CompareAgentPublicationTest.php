<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\CompareAgentPublication;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Sessions\Events\FileChangesRecorded;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(CompareAgentPublication::class)]
final class CompareAgentPublicationTest extends EngineTestCase
{
    use SeedsAccounts;

    #[WritesRecords('an agent whose files were never compared')]
    public function test_a_change_of_one_agent_gathers_the_files_of_that_agent_alone(): void
    {
        $changed = $this->runningAgent();
        $other = $this->runningAgent();

        AgentPublication::query()->update(['current_digest' => null]);

        $this->raiseChangeOf($changed);

        $this->assertTrue($this->isCompared($changed));
        $this->assertFalse($this->isCompared($other));
    }

    public function test_an_agent_without_files_of_the_journal_is_left_alone(): void
    {
        $agent = $this->agentActor();

        $this->raiseChangeOf($agent);

        $this->assertDatabaseMissing('agent_publications', ['actor_id' => $agent->actorId()]);
    }

    /**
     * An agent that runs and has a version of its files in use.
     */
    private function runningAgent(): Actor
    {
        $agent = $this->agentActor();
        $version = CreatePublicationVersionData::new([]);

        $this->dispatch(new CreatePublicationVersionCommand($agent->actorId(), 0, $version));
        $this->workInRun($agent, 'inbox:chat');

        return $agent;
    }

    /**
     * The agent changed files of its folder.
     */
    private function raiseChangeOf(Actor $agent): void
    {
        event(new FileChangesRecorded(
            'run',
            $agent->actorId(),
            'inbox:chat',
            $agent->actorId(),
            touchesInstructions: true,
        ));
    }

    /**
     * Whether the agent's files of now were gathered since.
     */
    private function isCompared(Actor $agent): bool
    {
        return AgentPublication::query()->forActor($agent->actorId())->whereNotNull('current_digest')->exists();
    }
}
