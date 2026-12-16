<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\DisplayDelivery;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\ProcessReader;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\DockableProcess;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Support\MarkPreviewFilter;
use Domain\Chat\Support\MarkRegistry;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;

/**
 * Marks a new command in the chat its run works in and docks it there; nothing for a command of a run of anything else
 * or a chat that is gone. Each of the two is shown on its own, so one failing leaves the other.
 */
final readonly class DockProcessOfChat implements DisplayOnly
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private MarkRegistry $marks,
        private ProcessReader $processes,
        private MarkPreviewFilter $previews,
        private DisplayDelivery $delivery,
    ) {}

    /**
     * Writes the command's line in its run's chat, with the name of its program when it is a known one, and offers the
     * command to that chat's dock.
     */
    public function handle(ProcessCreated $created): void
    {
        foreach ($this->runs->originOfProcess($created->processId) as $origin) {
            $this->delivery->attempt(self::class, fn () => $this->mark($origin, $created->processId));

            foreach (InboxSubject::inboxIdOf($origin->subject)->filter($this->isChat(...)) as $inboxId) {
                $this->commands->dispatch(new DockRecordCommand($inboxId, new DockableProcess($created->processId)));
            }
        }
    }

    /**
     * Writes the command's line in the chat of its run.
     */
    private function mark(RunOrigin $origin, string $processId): void
    {
        $program = $this->processes->commandOf($processId)->map($this->programOf(...))->getOrElse('');
        $source = new MarkSource($origin, self::class, MarkRegistry::PROCESS, MarkStep::Process, $processId);
        $content = new MarkContent($program, ['id' => $processId]);

        foreach ($this->marks->commandOf($source, MarkRegistry::PROCESS, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }

    /**
     * The safe name of the command's program, or a plain word for one the chat does not know.
     */
    private function programOf(string $command): string
    {
        return $this->previews->commandLine($command)->title;
    }

    /**
     * Whether a chat of that id exists.
     */
    private function isChat(string $inboxId): bool
    {
        return $this->inboxes->find($inboxId)->isDefined();
    }
}
