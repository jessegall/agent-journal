<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Listeners\SwitchAgentsOffRefusedAccount;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SwitchAgentsOffRefusedAccount::class)]
final class SwitchAgentsOffRefusedAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_whose_program_runs_on_a_refused_account_moves_to_one_that_works(): void
    {
        $this->actor();
        $spare = $this->codexAccount('Spare');
        $own = $this->codexAccount('Own');
        $running = Agent::query()->findOrFail($this->agentOn($own)->id);
        $resting = Agent::query()->findOrFail($this->agentOn($own)->id);

        $this->dispatch(new CreateDriverRunCommand(
            $running->actor_id,
            'refused',
            DriverRun::hashOf('token'),
            $running->driver,
        ));
        $this->dispatch(new RecordRefusedSignInCommand($own));

        $this->assertSame($spare, $running->refresh()->account_id);
        $this->assertSame($own, $resting->refresh()->account_id);
    }
}
