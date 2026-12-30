<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Settings\AppEnvironment;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SwitchAgentAbilitiesCommand::class)]
final class SwitchAgentAbilitiesCommandTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_switches_each_ability_off_on_its_own(): void
    {
        $this->actor();

        $agent = $this->newAgent();

        $this->assertTrue($agent->startsAgents);
        $this->assertTrue($agent->answersChildQuestions);

        $data = SwitchAgentAbilitiesData::new(startsAgents: false);

        $this->dispatch(new SwitchAgentAbilitiesCommand($agent->id, $data));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'starts_agents' => false,
            'answers_child_questions' => true,
        ]);
    }

    public function test_no_agent_switches_them(): void
    {
        $this->actor();

        $agent = $this->newAgent();
        $data = SwitchAgentAbilitiesData::new(startsAgents: false, answersChildQuestions: false);
        $command = new SwitchAgentAbilitiesCommand($agent->id, $data);

        $this->expectException(AgentRefused::class);

        $this->asActor($this->agentActor(), fn () => $this->dispatch($command));
    }

    public function test_errors_of_the_journal_are_off_and_switched_on_only_while_it_is_developed(): void
    {
        $this->actor();

        $agent = $this->newAgent();
        $data = SwitchAgentAbilitiesData::new(hearsJournalErrors: true);

        $this->assertFalse($agent->hearsJournalErrors);

        $this->assertThrows(
            fn () => $this->dispatch(new SwitchAgentAbilitiesCommand($agent->id, $data)),
            AgentRefused::class,
        );

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'hears_journal_errors' => false,
        ]);

        config(['app.env' => 'local']);

        $this->app->forgetInstance(AppEnvironment::class);

        $this->dispatch(new SwitchAgentAbilitiesCommand($agent->id, $data));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'hears_journal_errors' => true,
        ]);
    }

    /**
     * An agent of the signed-in user.
     */
    private function newAgent(): AgentResource
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');

        return $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
    }
}
