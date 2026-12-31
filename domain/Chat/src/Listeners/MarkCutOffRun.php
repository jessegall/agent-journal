<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunCutOff;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Core\Agents\Events\AgentRestarted;

/**
 * Marks in the chat that the agent starts again after its turn was cut off.
 */
#[DisplayOnly]
final readonly class MarkCutOffRun
{
    public function __construct(
        private CommandBus $commands,
        private ToolMarkReader $marks,
        private DriverRunStore $runs,
    ) {}

    /**
     * Writes the one restarted mark of each try in the chat the run worked for; none for an agent that does not go on by
     * itself.
     */
    public function handle(DriverRunCutOff|AgentRestarted $event): void
    {
        if ($event instanceof AgentRestarted) {
            foreach ($this->runs->findFirst(DriverRunFilters::all()->only($event->runId)) as $run) {
                $this->mark($run->origin(), "{$event->runId}:{$event->try}");
            }

            return;
        }

        if ($event->isToGoOn) {
            $this->mark(new RunOrigin($event->runId, $event->actorId, $event->subject), $event->runId);
        }
    }

    /**
     * Writes the mark with the id in the chat of the run.
     */
    private function mark(RunOrigin $origin, string $id): void
    {
        $source = new MarkSource($origin, self::class, ToolMarkReader::RESTARTED, MarkStep::Lifecycle, $id);

        foreach ($this->marks->commandOf($source, ToolMarkReader::RESTARTED, new MarkContent()) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
