<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\ConfirmAccount\ConfirmAccountCommand;
use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\OpensTerminalAgents;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConfirmAccountCommand::class)]
final class ConfirmAccountTest extends EngineTestCase
{
    use OpensTerminalAgents;
    use SeedsAccounts;

    public function test_an_agent_the_new_account_answered_forgets_the_one_before_it(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();
        $accountId = $this->chosenAccountFor($agent);

        $this->dispatch(new TakeChosenAccountCommand($agent->id));
        $this->dispatch(new ConfirmAccountCommand($agent->id));

        $confirmed = Agent::query()->findOrFail($agent->id);

        $this->assertSame($accountId, $confirmed->account_id);
        $this->assertTrue($confirmed->previous_choice->isEmpty());
    }
}
