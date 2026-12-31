<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Jobs\LookForFirstAnswer;
use Domain\Core\Agents\Turns\StartRecorder;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Watches whether the provider answers a turn on the machine of a user, whose stream the journal does not read.
 */
#[Scoped]
final readonly class WatchForFirstAnswer
{
    public function __construct(private StartRecorder $starts, private Dispatcher $jobs) {}

    /**
     * Has the agent read its prompt and looks some seconds later whether an answer came. A turn that stops without a tool
     * takes the wait away.
     */
    public function handle(HookCalled $called): void
    {
        if (! $called->isOnMachine) {
            return;
        }

        if ($called->isPrompt()) {
            // The turn before may have ended while it still waited for an answer.
            $this->starts->reach($called->actorId, StartStep::ReadPrompt);

            $this->jobs->dispatch(LookForFirstAnswer::afterPrompt($called->runId, $called->hookId));
        } elseif ($called->isStop() && ! $called->followsTool) {
            $this->starts->finishAll($called->actorId);
        }
    }
}
