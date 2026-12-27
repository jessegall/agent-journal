<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkReader;

/**
 * Marks a chat's agent as stopped as soon as someone requests that its run stop.
 */
#[DisplayOnly]
final readonly class MarkStoppedRun
{
    public function __construct(private CommandBus $commands, private ToolMarkReader $marks) {}

    /**
     * Writes the one stopped mark of the turn in the chat the run works for, among what the stopped agent did; a second
     * stop of the turn, and a run for anything else, gets none.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        $origin = new RunOrigin($stop->runId, $stop->actorId, $stop->subject);
        $stoppedId = $stop->turnId->getOrElse($stop->runId);
        $source = new MarkSource($origin, self::class, ToolMarkReader::STOPPED, MarkStep::Lifecycle, $stoppedId);

        foreach ($this->marks->commandOf($source, ToolMarkReader::STOPPED, new MarkContent()) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
