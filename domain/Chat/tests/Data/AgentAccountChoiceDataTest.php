<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Data;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use Domain\Chat\Data\AgentAccountChoiceData;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentAccountChoiceData::class)]
final class AgentAccountChoiceDataTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * @param  list<class-string<Driver>>  $keptDrivers
     */
    #[TestWith([[], 'chat.agent_menu.new_session'])]
    #[TestWith([[AppServerDriver::class], 'chat.agent_menu.earlier_session'])]
    public function test_an_account_of_another_program_says_which_session_the_agent_goes_on_in(
        array $keptDrivers,
        string $noteKey,
    ): void {
        $this->actor();

        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $account = Account::query()->findOrFail($this->codexAccount('Work'))->asResource();

        $choice = AgentAccountChoiceData::forAgent($agent, $account, $keptDrivers);

        $this->assertSame(__($noteKey), $choice->note->get());
    }
}
