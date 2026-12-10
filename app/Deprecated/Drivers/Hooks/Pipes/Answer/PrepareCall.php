<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Agents\Events\ContextStarted;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Events\ToolCallFinished;
use App\Deprecated\Drivers\Hooks\CallStages\LockedCall;
use App\Deprecated\Drivers\Hooks\CallStages\PreparedCall;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Does what a new call does before the walk, after the replay check: announces a context start to its observers and
 * announces a finished tool call.
 *
 * @deprecated
 */
final readonly class PrepareCall implements Pipe
{
    public function __construct(
        private Dispatcher $events,
    ) {}

    public function handle(LockedCall $locked): PreparedCall
    {
        $call = $locked->call;

        $hook = $call->input->identity();

        foreach ($call->input->contextStart() as $type) {
            $this->events->dispatch(new ContextStarted($call->target, $hook->hookId, $type));
        }

        $finished = $call->input->finishedTool();

        if ($finished->isDefined()) {
            $this->events->dispatch(new ToolCallFinished($call->target, $finished->get()));
        }

        return $locked->prepared();
    }
}
