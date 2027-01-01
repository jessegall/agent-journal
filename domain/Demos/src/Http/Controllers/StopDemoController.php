<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Http\Responses\PageActionResponder;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Http\Requests\DemoStopRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Stops the demo by hand because a manager asks.
 */
final readonly class StopDemoController
{
    public function __construct(private DemoRuns $runs, private PageActionResponder $responder) {}

    public function __invoke(DemoStopRequest $request): RedirectResponse
    {
        $this->runs->stop($request->demo()->demoId);

        return $this->responder->back();
    }
}
