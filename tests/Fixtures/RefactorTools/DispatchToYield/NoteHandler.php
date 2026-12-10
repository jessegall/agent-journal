<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DispatchToYield;

use Illuminate\Contracts\Events\Dispatcher;

final class NoteHandler
{
    public function __construct(private Dispatcher $events) {}

    public function handle(NoteCommand $command): void
    {
        $this->events->dispatch(new NoteAdded($command->id));
    }
}
