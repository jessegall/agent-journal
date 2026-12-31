<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\OpensTerminalAgents;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeChosenAccountCommand::class)]
final class TakeChosenAccountTest extends EngineTestCase
{
    use OpensTerminalAgents;
    use SeedsAccounts;

    public function test_the_agent_goes_on_with_what_was_chosen_and_keeps_what_it_had(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();
        $accountId = $this->chosenAccountFor($agent);

        $this->recordEvents();

        $this->dispatch(new TakeChosenAccountCommand($agent->id));

        $taken = Agent::query()->findOrFail($agent->id);

        $this->assertSame([$accountId, 'sonnet', 'high'], [
            $taken->account_id,
            $taken->model->key(),
            $taken->effort->key(),
        ]);

        $this->assertTrue($taken->next_choice->isEmpty());
        $this->assertSame($agent->accountId, $taken->previous_choice->get()->accountId);
        $this->assertRaised(AgentSwitched::class);
    }

    public function test_an_agent_nothing_was_chosen_for_stays_as_it_is(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();

        $this->dispatch(new TakeChosenAccountCommand($agent->id));

        $kept = Agent::query()->findOrFail($agent->id);

        $this->assertSame($agent->accountId, $kept->account_id);
        $this->assertTrue($kept->previous_choice->isEmpty());
    }
}
