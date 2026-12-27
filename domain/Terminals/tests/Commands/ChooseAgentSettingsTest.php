<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Commands\ChooseAgentSettings\ChooseAgentSettingsCommand;
use Domain\Terminals\Dto\StartSelection;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseAgentSettingsCommand::class)]
final class ChooseAgentSettingsTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string MODEL = 'gpt-6-luna';

    private const string EFFORT = 'high';

    public function test_another_account_switches_the_agent(): void
    {
        $this->actor();

        $agentId = $this->agentOn($this->codexAccount('Home'))->id;
        $workId = $this->codexAccount('Work');

        $this->recordEvents();

        $agent = $this->choose($agentId, $workId);

        $this->assertSame([$workId, self::MODEL, self::EFFORT], $this->settingsOf($agent));
        $this->assertRaised(AgentSwitched::class);
    }

    public function test_its_own_account_changes_only_the_model_and_the_effort(): void
    {
        $this->actor();

        $homeId = $this->codexAccount('Home');

        $this->assertKeepsAccount($homeId, $homeId);
    }

    public function test_the_login_on_the_machine_changes_only_the_model_and_the_effort(): void
    {
        $this->actor();

        $this->assertKeepsAccount($this->codexAccount('Home'), StartSelection::MACHINE_LOGIN);
    }

    /**
     * Asserts that an agent on the account stays on it when the other is chosen, with its model and effort changed.
     */
    private function assertKeepsAccount(string $accountId, string $chosenId): void
    {
        $agentId = $this->agentOn($accountId)->id;

        $this->recordEvents();

        $agent = $this->choose($agentId, $chosenId);

        $this->assertSame([$accountId, self::MODEL, self::EFFORT], $this->settingsOf($agent));
        $this->assertRaised(AgentUpdated::class);
        $this->assertNotRaised(AgentSwitched::class);
    }

    /**
     * Chooses the account for the agent, with a model and an effort it does not run on yet.
     */
    private function choose(string $agentId, string $accountId): AgentContract
    {
        $this->dispatch(new ChooseAgentSettingsCommand($agentId, self::MODEL, self::EFFORT, new Some($accountId)));

        return $this->domain(AgentsApi::class)->findOrFailById($agentId);
    }

    /**
     * The account, the model and the effort the agent runs on.
     *
     * @param  AgentContract  $agent
     * @return array{string, string, string}
     */
    private function settingsOf(AgentContract $agent): array
    {
        return [$agent->accountId, $agent->model->key(), $agent->effort->key()];
    }
}
