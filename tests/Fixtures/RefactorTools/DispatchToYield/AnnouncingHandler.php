<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DispatchToYield;

use Illuminate\Contracts\Events\Dispatcher;

final class AnnouncingHandler
{
    public function __construct(private Dispatcher $events) {}

    public function handle(NoteCommand $command): void
    {
        $this->announce($command);
    }

    private function announce(NoteCommand $command): void
    {
        $this->events->dispatch(new NoteAdded($command->id));
    }
}
