<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Events\ProcessCreated;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\MarkPreviewFilter;
use Domain\Chat\Support\MarkRegistry;

/**
 * Marks a new command in the chat its run works in; nothing for a command of a run of anything else or a chat that is
 * gone.
 */
final readonly class MarkProcessOfChat implements DisplayOnly
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private MarkRegistry $marks,
        private ProcessReader $processes,
        private MarkPreviewFilter $previews,
        private DisplayDelivery $delivery,
    ) {}

    /**
     * Writes the command's line in its run's chat, with the name of its program when it is a known one.
     */
    public function handle(ProcessCreated $created): void
    {
        foreach ($this->runs->originOfProcess($created->processId) as $origin) {
            $this->delivery->attempt(self::class, fn () => $this->mark($origin, $created->processId));
        }
    }

    /**
     * Writes the command's line in the chat of its run.
     */
    private function mark(RunOrigin $origin, string $processId): void
    {
        $preview = $this->processes->commandOf($processId)->map($this->executableOf(...));
        $source = new MarkSource($origin, self::class, MarkRegistry::PROCESS, MarkStep::Process, $processId);
        $content = new MarkContent(['id' => $processId], $preview);

        foreach ($this->marks->commandOf($source, MarkRegistry::PROCESS, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }

    /**
     * The safe name of the command's program, or a plain word for one the chat does not know.
     */
    private function executableOf(string $command): string
    {
        return $this->previews->commandLine($command)->title;
    }
}
