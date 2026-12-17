<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\ActorProgramReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;

#[EngineTest(ActorProgramReader::class)]
final class ActorProgramReaderTest extends EngineTestCase
{
    public function test_an_agent_runs_on_the_program_of_its_driver_and_a_user_on_none(): void
    {
        $user = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $reader = $this->app->make(ActorProgramReader::class);

        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->providerOf($agent)->get());
        $this->assertTrue($reader->providerOf($user)->isEmpty());
    }

    public function test_an_agent_on_the_users_machine_has_its_program_but_no_project_files_read_on_the_server(): void
    {
        $this->actor();

        $actors = $this->domain(ActorsApi::class);
        $inContainer = $actors->findOrFail($actors->create()->id);
        $onMachine = $actors->findOrFail($actors->create()->id);
        $agents = $this->domain(AgentsApi::class);

        $agents->create($inContainer, $this->accountId(), CreateAgentData::from([
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $agents->create($onMachine, $this->accountId(), CreateAgentData::from([
            'driver' => TerminalDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $reader = $this->app->make(ActorProgramReader::class);

        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->providerOf($onMachine)->get());
        $this->assertInstanceOf(ClaudeAccountProvider::class, $reader->containerProviderOf($inContainer)->get());
        $this->assertTrue($reader->containerProviderOf($onMachine)->isEmpty());
    }
}
