<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Drivers\DriverWorkSignals;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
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
        $run = DriverRun::query()->findOrFail($started->id);
        $agent = Agent::query()->forActorIds([$started->actorId])->sole();

        $request = new Request();

        $request->attributes->set('driver_run', $run);

        $signals = $this->app->make(DriverWorkSignals::class);
        $before = $signals->offerTo($request)->get();

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(effort: 'high')));

        $this->assertNotSame($before, $signals->offerTo($request)->get());
    }
}
