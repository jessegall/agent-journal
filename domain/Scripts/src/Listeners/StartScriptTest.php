<?php

declare(strict_types=1);

namespace Domain\Scripts\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use Domain\Scripts\Events\ScriptTestQueued;
use Domain\Scripts\Jobs\AdvanceScriptTest;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * @deprecated
 */
final readonly class StartScriptTest implements Listener
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(ScriptTestQueued $queued): void
    {
        $this->jobs->dispatch(new AdvanceScriptTest($queued->runId));
    }
}
