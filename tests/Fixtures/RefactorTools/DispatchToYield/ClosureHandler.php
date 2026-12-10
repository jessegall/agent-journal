<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DispatchToYield;

use Illuminate\Contracts\Events\Dispatcher;

final class ClosureHandler
{
    public function __construct(private Dispatcher $events) {}

    public function handle(NoteCommand $command): void
    {
        array_map(function (int $id): void {
            $this->events->dispatch(new NoteAdded($id));
        }, [$command->id]);
    }
}
