<?php

declare(strict_types=1);

namespace App\Scripts\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Scripts\Events\ScriptTestQueued;
use App\Scripts\Jobs\AdvanceScriptTest;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class StartScriptTest implements Listener
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(ScriptTestQueued $queued): void
    {
        $this->jobs->dispatch(new AdvanceScriptTest($queued->runId));
    }
}
