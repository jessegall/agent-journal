<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\MoveBusyTurn\MoveBusyTurnCommand;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Events\AgentChoiceTaken;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveBusyTurnCommand::class)]
final class MoveBusyTurnTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_turn_that_goes_on_elsewhere_is_told_and_leaves_the_agent_as_it_was(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);
        $busy = new UsedChoiceData($accountId, 'codex', 'gpt-6-luna', 'low');
        $next = new UsedChoiceData($accountId, 'codex', 'gpt-6.1-terra', 'low');
        $move = new MoveBusyTurnData('inbox', $busy, $next);

        $this->journal->dispatched(
            [new MoveBusyTurnCommand($agent->id, $move)],
            static function (AgentAssertableJournal $journal): void {
                $journal->assertRaised(BusyTurnMoved::class, times: 1);
                $journal->assertRaised(AgentChoiceTaken::class, times: 0);
            },
        );

        $this->assertSame('gpt-6-luna', Agent::query()->findOrFail($agent->id)->model->key());
    }
}
