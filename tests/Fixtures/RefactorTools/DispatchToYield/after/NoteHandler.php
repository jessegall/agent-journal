<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DispatchToYield;

use Illuminate\Contracts\Events\Dispatcher;
use Generator;

final class NoteHandler
{
    public function __construct(private Dispatcher $events) {}

    public function handle(NoteCommand $command): Generator
    {
        yield new NoteAdded($command->id);
    }
}
