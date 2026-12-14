<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueueOnlyCommandValidator\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Tests\Fixtures\QueueOnlyCommandValidator\RemindNoteCommand;

final readonly class RemindOpenNote
{
    public function __construct(private CommandBus $commands) {}

    public function handle(object $event): void
    {
        $this->commands->dispatch(new RemindNoteCommand($event->noteId));
    }
}
