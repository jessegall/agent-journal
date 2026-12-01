<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\LockedCall;
use App\Drivers\Hooks\CallStages\PreparedCall;
use App\Drivers\Hooks\ContextCollection;
use App\Drivers\Hooks\FinishedToolCalls;

/**
 * Does what a new call does before the walk, after the replay check: collects a context start's reminders and
 * announces a finished tool call.
 */
final readonly class PrepareCall implements Pipe
{
    public function __construct(
        private ContextCollection $context,
        private FinishedToolCalls $toolCalls,
    ) {}

    public function handle(LockedCall $locked): PreparedCall
    {
        $call = $locked->call;
        $reminders = $this->context->collectReminders($call->target, $call->input);

        $this->toolCalls->announce($call->target, $call->input);

        return $locked->prepared($reminders);
    }
}
