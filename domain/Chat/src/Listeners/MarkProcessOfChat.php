<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Events\ProcessCreated;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\MarkPreviewFilter;
use Domain\Chat\Support\ShellCallOrigins;
use Domain\Chat\Support\ToolMarkReader;

/**
 * Marks a new command in the chat its run works in; nothing for a process the agent started beside its work, which has a
 * card there, for a command of a run of anything else, or for a chat that is gone.
 */
#[DisplayOnly]
final readonly class MarkProcessOfChat
{
    public function __construct(
        private CommandBus $commands,
        private ShellCallOrigins $origins,
        private ToolMarkReader $marks,
        private ProcessReader $processes,
        private MarkPreviewFilter $previews,
        private DisplayDelivery $delivery,
    ) {}

    /**
     * Writes the command's line in its run's chat, with the name of its program when it is a known one.
     */
    public function handle(ProcessCreated $created): void
    {
        if ($created->isInBackground && ! $created->isOfNative) {
            return;
        }

        foreach ($this->origins->originOf($created->processId) as $origin) {
            $this->delivery->attempt(self::class, fn () => $this->mark($origin, $created));
        }
    }

    /**
     * Writes the command's line in the chat of its run, with the icon of its type.
     */
    private function mark(RunOrigin $origin, ProcessCreated $created): void
    {
        $id = $created->processId;
        $preview = $this->processes->commandOf($id)->flatMap($this->previews->programNameOf(...));
        $icon = $created->type->icon();
        $source = new MarkSource($origin, self::class, ToolMarkReader::PROCESS, MarkStep::Process, $id);
        $content = new MarkContent(['id' => $id], $preview, icon: new Some($icon));

        foreach ($this->marks->commandOf($source, ToolMarkReader::PROCESS, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
