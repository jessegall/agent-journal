<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\ToolFinished;
use App\Drivers\Events\ToolCallFinished;
use App\States\Data\StackTarget;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notifies the other areas that an agent's tool call finished, in the hook transaction after the replay check, so a
 * replayed call is told once only.
 */
final readonly class FinishedToolCallNotifier
{
    public function __construct(
        private Dispatcher $events,
    ) {}

    public function announce(StackTarget $target, HookInput $input): void
    {
        if (! $input instanceof ToolFinished) {
            return;
        }

        $this->events->dispatch(new ToolCallFinished($target, $input->finishedTool));
    }
}
