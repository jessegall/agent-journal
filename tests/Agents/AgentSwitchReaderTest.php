<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Settings\AppEnvironment;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentSwitchReader;
use Domain\Core\Agents\Data\AgentSwitchesData;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Support;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Support\AgentSwitchReader::class)]
final class AgentSwitchReaderTest extends EngineTestCase
{
    use DrivesProfiledAgent;
    use SeedsAccounts;

    public function test_both_switches_are_on_and_the_row_below_is_about_questions(): void
    {
        $this->actor();

        $this->agent = $this->agentActor();

        $switches = $this->switches();

        $this->assertTrue($switches->isStarting);
        $this->assertTrue($switches->starting->lockedBy->isEmpty());
        $this->assertSame(__('questions.switch.answers'), $switches->whileStarting[0]->title);
    }

    public function test_the_switch_is_off_once_a_user_turned_it_off(): void
    {
        $this->actor();

        $this->agent = $this->agentActor();

        $data = SwitchAgentAbilitiesData::new(startsAgents: false);

        $this->dispatch(new SwitchAgentAbilitiesCommand($this->found()->id, $data));

        $this->assertFalse($this->switches()->isStarting);
        $this->assertTrue($this->switches()->starting->choices[1]->isCurrent);
    }

    public function test_a_profile_that_forbids_agents_holds_it_off_and_says_so(): void
    {
        $this->actor();

        $this->agent = $this->agentActor();

        $this->limitTo(['canStartAgents' => false]);

        $switches = $this->switches();

        $this->assertFalse($switches->isStarting);
        $this->assertSame(__('profiles.start_lock'), $switches->starting->lockedBy->get());
    }

    public function test_journal_errors_stands_apart_only_while_the_journal_is_developed(): void
    {
        $this->actor();

        $this->agent = $this->agentActor();

        $this->assertSame([], $this->switches()->apart);

        config(['app.env' => 'local']);

        $this->app->forgetInstance(AppEnvironment::class);

        $apart = $this->switches()->apart;

        $this->assertCount(1, $apart);
        $this->assertSame(__('agents.switches.errors'), $apart[0]->title);
        $this->assertTrue($apart[0]->choices[1]->isCurrent);
    }

    private function switches(): AgentSwitchesData
    {
        return $this->app->make(AgentSwitchReader::class)->switchesOf($this->found())->get();
    }

    private function found(): AgentContract
    {
        $filters = AgentFilters::forActors($this->agent->actorId());

        return $this->domain(AgentsApi::class)->findFirst($filters)->get();
    }
}
