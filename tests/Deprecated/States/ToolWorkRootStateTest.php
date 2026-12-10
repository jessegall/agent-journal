<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Processes\Events\ProcessOutputNumbered;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\StateBuilder;
use App\Deprecated\States\StartPayloads\OutputStart;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\ToolWorkRootState;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\Skills\NewestSessionViewsScope;
use Tests\Deprecated\TestCase;

/**
 * A numbered output of an agent's run puts its state on that agent's stack, so the agent is notified of its result;
 * a skill the agent loaded whole is recorded as read, asked for or not.
 */
#[TestsState(ToolWorkRootState::class)]
final class ToolWorkRootStateTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    private const array TABLES = ['agent_stacks', 'process_outputs', 'process_runs', 'skill_generations', 'skill_reads'];

    public function test_the_agent_that_runs_it_gets_the_output_state(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $output = $run->createProcessOutput();
        $work = $this->outputState($run, $output->number);
        $target = $this->journal->sessionCalled('Runner')->target;
        $root = new ToolWorkRootState(new SessionStart($target));
        $numbered = new ProcessOutputNumbered($run->id, $output->number, $run->owningActor());

        $this->journal->stateOn('Runner', $root, fn (StateHandle $state) => $state
            ->event($numbered, fn (StateAssert $stack) => $stack->pushed($work)));
    }

    public function test_a_skill_loaded_whole_is_recorded_as_read_though_nobody_requested(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Reader')->refreshSkills();
        $session = $this->journal->sessionCalled('Reader');
        $this->journal->handSkillsTo($session);
        $target = $session->target;
        $root = new ToolWorkRootState(new SessionStart($target));

        $this->journal->stateOn('Reader', $root, fn (StateHandle $state) => $state
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $stack) => $stack->isLive()));

        $targetReads = new NewestSessionViewsScope($target->sessionId, 5);
        $reads = array_values(AgentSessionResolver::one($target->sessionId)->resolve()->skillReadEntries()->tap($targetReads)->get()->all());

        $this->assertSame(['journal'], array_column($reads, 'skill_key'));
    }

    private function outputState(ProcessRun $run, int $number): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new OutputStart($run->id, $this->journal->agentCalled('Runner')->id, $number),
        );
    }
}
