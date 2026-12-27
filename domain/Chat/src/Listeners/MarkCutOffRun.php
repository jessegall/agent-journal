<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunCutOff;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkReader;

/**
 * Marks in the chat that the agent starts again after its turn was cut off.
 */
#[DisplayOnly]
final readonly class MarkCutOffRun
{
    public function __construct(private CommandBus $commands, private ToolMarkReader $marks) {}

    /**
     * Writes the one restarted mark of the run in the chat it worked for; none for an agent that does not go on by itself.
     */
    public function handle(DriverRunCutOff $cutOff): void
    {
        if (! $cutOff->isToGoOn) {
            return;
        }

        $origin = new RunOrigin($cutOff->runId, $cutOff->actorId, $cutOff->subject);
        $source = new MarkSource($origin, self::class, ToolMarkReader::RESTARTED, MarkStep::Lifecycle, $cutOff->runId);

        foreach ($this->marks->commandOf($source, ToolMarkReader::RESTARTED, new MarkContent()) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
