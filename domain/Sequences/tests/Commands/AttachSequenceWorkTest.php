<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Commands;

use App\States\Contracts\StateBuilder;
use Domain\Sequences\Commands\AttachSequenceWork\AttachSequenceWorkCommand;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;
use Domain\Sequences\Tests\Fixtures\SequenceFixtures;
use Domain\Sequences\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * A started run goes on its agent's stack, and attaching it again keeps the one frame.
 */
#[TestsCommand(AttachSequenceWorkCommand::class)]
final class AttachSequenceWorkTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['sequence_runs', 'agent_stacks', 'shell_receipts'];

    private const string RUN = 'Close a task';

    public function test_the_run_is_on_the_stack_once(): void
    {
        $this->journal->owner()->agent('Writer')->actAs('Writer');
        $runs = $this->journal->fixtures(SequenceFixtures::class)->run(self::RUN, ['Read the brief.'])
            ->startRun(self::RUN, 'Writer');
        $run = $runs->runCalled(self::RUN);
        $target = $this->journal->sessionOf('Writer')->target;

        $this->journal->run(new AttachSequenceWorkCommand($run->id, $target));

        $following = $this->app->make(StateBuilder::class)->make(new SequenceRunStart($run));
        $this->journal->stateOn('Writer', $following, fn (StateHandle $state) => $state);
    }
}
