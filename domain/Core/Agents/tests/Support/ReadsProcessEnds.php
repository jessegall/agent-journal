<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadProcessTool;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Illuminate\Support\Facades\Queue;

/**
 * Has an agent in any place start a process, get the notice of its end and read it.
 */
trait ReadsProcessEnds
{
    use StartsBackgroundProcesses;

    /**
     * Has the agent start a process in its run and ends it, and gives its id.
     */
    private function endedProcessIn(DriverRunContract $run, Actor $agent): string
    {
        $this->mockLauncher()->shouldReceive('start')->andReturnTrue();

        $this->nextToolOf($agent);

        $processId = $this->asActor($agent, function () use ($run): string {
            $this->app->make(CurrentRun::class)->enter($run);

            $data = CreateBackgroundProcessData::new('the tests', 'npm test');

            return $this->dispatch(new CreateBackgroundProcessCommand($data))->id;
        });

        $this->finishProcess($processId, 0);

        return $processId;
    }

    /**
     * Takes the queued notices to their agents.
     */
    private function deliverNotices(): void
    {
        foreach (Queue::pushed(DeliverNotice::class) as $job) {
            $this->app->call([$job, 'handle']);
        }
    }

    /**
     * Has the agent read the process with its tool.
     */
    private function readProcess(Actor $agent, string $processId): void
    {
        $this->asActor(
            $agent,
            static fn () => JournalServer::tool(ReadProcessTool::class, ['process' => $processId])->assertHasNoErrors(),
        );
    }

    /**
     * The answer to the next tool of the agent.
     */
    private function nextToolOf(Actor $agent): HookResponse
    {
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));

        return $this->asActor(
            $agent,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)),
        );
    }
}
