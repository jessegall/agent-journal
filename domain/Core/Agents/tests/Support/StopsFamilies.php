<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Str;

/**
 * Seeds agents below a parent that work on a turn, stops the parent and reads who was noted to go on with whom.
 */
trait StopsFamilies
{
    use SeedsAssignments;

    /**
     * Opens a turn of the agent on the driver, or the one tests use.
     *
     * @param  class-string  $driver
     */
    private function turnOf(AgentContract $agent, string $driver): DriverRun
    {
        $id = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $this->openInbox('Work', [$agent])->id,
            DriverRun::hashOf(Str::random()),
            driver: $driver,
            workingFolder: None::create(),
        ))->id;

        return DriverRun::query()->findOrFail($id);
    }

    /**
     * Stops the agent's turn, as a person does, without a container to end.
     */
    private function stopTurnOf(AgentContract $agent): void
    {
        $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $this->domain(AgentsApi::class)->stop($agent->id);
    }

    /**
     * Has the agent's driver take a prompt, which starts its next turn.
     */
    private function promptTo(AgentContract $agent): void
    {
        $call = new HookCall('UserPromptSubmit', ['prompt' => 'Go.'], ToolType::Other);

        $this->asActor($agent, fn () => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)));
    }

    /**
     * The actor the agent stopped with and has not gone on with; blank for none.
     */
    private function stoppedWith(AgentContract $agent): string
    {
        return Agent::query()->findOrFail($agent->id)->stopped_with_actor_id->getOrElse('');
    }
}
