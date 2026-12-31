<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\ConfirmAccount\ConfirmAccountCommand;
use Domain\Core\Agents\Commands\ReturnToAccount\ReturnToAccountCommand;
use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\OpensTerminalAgents;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReturnToAccountCommand::class)]
final class ReturnToAccountTest extends EngineTestCase
{
    use OpensTerminalAgents;
    use SeedsAccounts;

    public function test_an_agent_whose_program_did_not_start_gets_back_what_it_had(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();

        $this->chosenAccountFor($agent);
        $this->dispatch(new TakeChosenAccountCommand($agent->id));
        $this->dispatch(new ReturnToAccountCommand($agent->id));

        $returned = Agent::query()->findOrFail($agent->id);

        $this->assertSame([$agent->accountId, 'haiku', 'low'], [
            $returned->account_id,
            $returned->model->key(),
            $returned->effort->key(),
        ]);

        $this->assertTrue($returned->previous_choice->isEmpty());
    }

    public function test_an_agent_the_new_account_answered_stays_there(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();
        $accountId = $this->chosenAccountFor($agent);

        $this->dispatch(new TakeChosenAccountCommand($agent->id));

        $this->dispatch(new ConfirmAccountCommand($agent->id));
        $this->dispatch(new ReturnToAccountCommand($agent->id));

        $this->assertSame($accountId, Agent::query()->findOrFail($agent->id)->account_id);
    }
}
