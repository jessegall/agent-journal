<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerJobs\Commands;

use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Sessions\Jobs\StopDepartingSession;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class StopSessionHandler
{
    public function __construct(private Dispatcher $jobs) {}

    public function direct(): void
    {
        $this->jobs->dispatch(new StopDepartingSession('session'));
    }

    public function deferred(): \Generator
    {
        yield new StopDepartingSession('session');
    }
}
