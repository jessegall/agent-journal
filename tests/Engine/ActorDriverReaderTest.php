<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\ActorDriverReader;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActorDriverReader::class)]
final class ActorDriverReaderTest extends EngineTestCase
{
    public function test_an_agent_runs_on_the_driver_of_its_driver_and_a_user_on_none(): void
    {
        $user = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $reader = $this->app->make(ActorDriverReader::class);

        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->providerOf($agent)->get());
        $this->assertTrue($reader->providerOf($user)->isEmpty());
    }

    public function test_an_agent_on_the_users_machine_has_its_driver_but_no_project_files_read_on_the_server(): void
    {
        $this->actor();

        $agents = $this->domain(AgentsApi::class);

        $inContainer = $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        $onMachine = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        $reader = $this->app->make(ActorDriverReader::class);

        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->providerOf($onMachine)->get());
        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->containerProviderOf($inContainer)->get());
        $this->assertTrue($reader->containerProviderOf($onMachine)->isEmpty());
    }

    public function test_an_agent_on_a_headless_driver_with_a_local_login_works_on_the_users_machine(): void
    {
        $this->actor();

        $localAccountId = (string) Str::ulid();

        $this->dispatch(
            new CreateLocalAccountCommand($localAccountId, CreateLocalAccountData::new(new ClaudeAccountProvider())),
        );

        $headless = $this->dispatch(
            new CreateAgentCommand(
                $localAccountId,
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        $reader = $this->app->make(ActorDriverReader::class);

        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->providerOf($headless)->get());
        $this->assertTrue($reader->containerProviderOf($headless)->isEmpty());
    }
}
