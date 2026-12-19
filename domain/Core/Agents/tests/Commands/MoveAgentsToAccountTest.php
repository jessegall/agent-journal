<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[CommandTest(MoveAgentsToAccountCommand::class)]
final class MoveAgentsToAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_whose_account_still_stands_stays_on_it(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);
        $nextId = $this->codexAccount('Home');

        $moved = $this->dispatch(new MoveAgentsToAccountCommand($nextId));

        $this->assertCount(0, $moved);

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
        ]);
    }
}
