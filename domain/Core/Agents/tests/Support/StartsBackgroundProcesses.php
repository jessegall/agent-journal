<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use Mockery\MockInterface;

/**
 * Starts background processes of an agent, as processes_start does, on a launcher that runs nothing.
 */
trait StartsBackgroundProcesses
{
    /**
     * Has the agent start the command as a named background process while it works in the inbox, and gives back the id
     * of the process.
     */
    private function backgroundProcessOf(Actor $agent, string $inboxId, string $name, string $command): string
    {
        return $this->startInBackground($agent, $inboxId, CreateBackgroundProcessData::new($name, $command));
    }

    /**
     * Has the agent start this process while it works in the inbox, and gives back its id.
     */
    private function startInBackground(Actor $agent, string $inboxId, CreateBackgroundProcessData $data): string
    {
        $this->mockLauncher()->shouldReceive('start')->andReturnTrue();

        return $this->asActor($agent, function () use ($agent, $inboxId, $data): string {
            $this->workInRun($agent, $inboxId);

            return $this->dispatch(new CreateBackgroundProcessCommand($data))->id;
        });
    }

    /**
     * A launcher that runs nothing and ends each process at once.
     */
    private function mockLauncher(): MockInterface
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $readers = ['refusalFor', 'outputOf', 'lastPrintedAt', 'usedSecondsOf', 'usedMemoryOf', 'unreportedEndOf'];

        foreach ($readers as $reader) {
            $launcher->shouldReceive($reader)->andReturn(None::create());
        }

        $launcher->shouldReceive('stop')->andReturnTrue();

        return $launcher;
    }

    /**
     * Ends the process with the exit code.
     */
    private function finishProcess(string $processId, int $exitCode): void
    {
        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(exitCode: $exitCode)));
    }
}
