<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Sessions\Events\SessionOpened;
use App\Sessions\States\Support\SessionStateLifecycle;

/**
 * Opens the session's stack on its base, the profile state at the bottom, in the start transaction. A start
 * with no parser to read its shell commands is refused before the driver starts.
 */
#[InCommandTransaction]
final readonly class OpenSessionStates implements Listener
{
    public function __construct(private SessionStateLifecycle $stacks) {}

    public function handle(SessionOpened $event): void
    {
        $this->stacks->openFor($event);
    }
}
