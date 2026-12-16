<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Support\MarkRegistry;

/**
 * Marks a chat's agent as stopped as soon as someone requests that its run stop.
 */
final readonly class MarkStoppedRun implements DisplayOnly
{
    public function __construct(private CommandBus $commands, private MarkRegistry $marks) {}

    /**
     * Writes the one stopped mark of the run in the chat it works for, among what the stopped agent did; a second stop
     * of the run, and a run for anything else, gets none.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        $origin = new RunOrigin($stop->runId, $stop->actorId, $stop->subject);
        $source = new MarkSource($origin, self::class, MarkRegistry::STOPPED, MarkStep::Lifecycle, $stop->runId);

        foreach ($this->marks->commandOf($source, MarkRegistry::STOPPED, new MarkContent()) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
