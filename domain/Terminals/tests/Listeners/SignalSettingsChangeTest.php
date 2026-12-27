<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Drivers\DriverWorkSignals;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Listeners\SignalSettingsChange;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Http\Request;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(SignalSettingsChange::class)]
final class SignalSettingsChangeTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_terminal_looks_for_work_at_once_when_its_agent_gets_another_effort(): void
    {
        $started = $this->startedClaudeChat();
        $agent = $this->agentOf($started);

        $this->assertSignals($started, new UpdateAgentCommand($agent->id, UpdateAgentData::new(effort: 'high')));
    }

    public function test_the_terminal_looks_for_work_at_once_when_another_model_is_chosen_in_its_chat(): void
    {
        $started = $this->startedClaudeChat();
        $agent = $this->agentOf($started);
        $choice = SwitchAgentAccountData::new(model: 'haiku', effort: 'medium');

        $this->assertSignals($started, new SwitchAgentAccountCommand($agent->id, $agent->account_id, $choice));
    }

    /**
     * Asserts that the command gives the terminal of the run another signal, which has it look for work.
     */
    private function assertSignals(DriverRunResource $started, Command $command): void
    {
        $request = new Request();

        $request->attributes->set('driver_run', DriverRun::query()->findOrFail($started->id));

        $signals = $this->app->make(DriverWorkSignals::class);
        $before = $signals->offerTo($request)->get();

        $this->dispatch($command);

        $this->assertNotSame($before, $signals->offerTo($request)->get());
    }

    /**
     * The agent that works in the terminal of the run.
     */
    private function agentOf(DriverRunResource $started): Agent
    {
        return Agent::query()->forActorIds([$started->actorId])->sole();
    }
}
