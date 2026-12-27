<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Events\TurnReplyWritten;

/**
 * Marks an agent's turn done once the reply it ended with is written in the chat its run worked in, so the mark
 * follows that reply and no message the agent merely sent elsewhere.
 */
#[DisplayOnly]
final readonly class MarkTurnDone
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private ToolMarkReader $marks,
    ) {}

    /**
     * Writes one done mark after the reply a turn ended with, in the chat its run worked in, unless the run was stopped;
     * a reply sent again writes no second one.
     */
    public function handle(TurnReplyWritten $written): void
    {
        if (! $this->isDone($written)) {
            return;
        }

        $source = new MarkSource(
            $written->origin,
            self::class,
            ToolMarkReader::DONE,
            MarkStep::Lifecycle,
            $written->messageId,
        );

        foreach ($this->marks->commandOf($source, ToolMarkReader::DONE, new MarkContent()) as $command) {
            $this->commands->dispatch($command);
        }
    }

    /**
     * Whether the reply ends a turn about this chat that nobody stopped.
     */
    private function isDone(TurnReplyWritten $written): bool
    {
        return $written->origin->subject === InboxSubject::of($written->inboxId)
            && $this->runs->exists(DriverRunFilters::ofOrigin($written->origin)->unstopped());
    }
}
