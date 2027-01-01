<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Commands\MoveBusyTurn\MoveBusyTurnCommand;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Events\AgentChoiceTaken;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveBusyTurnCommand::class)]
final class MoveBusyTurnTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsStarts;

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

    public function test_a_start_that_still_runs_says_which_model_has_no_room(): void
    {
        $agent = $this->agentStartingAt(StartStep::StartDriver, $this->actor());
        $inboxId = $this->startOf($agent)->inbox_id;
        $busy = new UsedChoiceData($this->accountId(), 'claude', 'haiku', 'low');
        $move = new MoveBusyTurnCommand($agent->id, new MoveBusyTurnData($inboxId, $busy, $busy));

        $this->journal->dispatched([$move], function () use ($agent): void {
            $start = $this->startOf($agent);

            $this->assertSame([StartStep::WaitForProvider], $start->stepsThatAre(StartStepStatus::Running));
            $this->assertSame(
                AgentWaitReason::ProviderBusy,
                StartProgressData::waitAmong($start->steps->items())->get()->reason,
            );
        });

        $this->journal->dispatched([$move], function () use ($agent): void {
            $this->assertCount(3, $this->startOf($agent)->steps);
        });
    }

    public function test_an_agent_that_starts_nothing_gets_no_start(): void
    {
        $agent = $this->agentActor();
        $busy = new UsedChoiceData($this->accountId(), 'claude', 'haiku', 'low');

        $this->dispatch(new MoveBusyTurnCommand($agent->id, new MoveBusyTurnData('inbox', $busy, $busy)));

        $this->assertDatabaseCount('agent_starts', 0);
    }
}
