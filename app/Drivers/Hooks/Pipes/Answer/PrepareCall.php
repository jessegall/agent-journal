<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Agents\Events\ContextStarted;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Drivers\Hooks\CallStages\PreparedCall;
use App\Drivers\Hooks\FinishedToolCallNotifier;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Does what a new call does before the walk, after the replay check: announces a context start to its observers and
 * announces a finished tool call.
 */
final readonly class PrepareCall implements Pipe
{
    public function __construct(
        private Dispatcher $events,
        private FinishedToolCallNotifier $toolCalls,
    ) {}

    public function handle(LockedCall $locked): PreparedCall
    {
        $call = $locked->call;

        $hook = $call->input->identity();

        foreach ($call->input->contextStart() as $type) {
            $this->events->dispatch(new ContextStarted($call->target, $hook->hookId, $type));
        }

        $this->toolCalls->announce($call->target, $call->input);

        return $locked->prepared();
    }
}
