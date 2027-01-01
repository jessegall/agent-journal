<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Http\Responses\PageActionResponder;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Http\Requests\DemoStartRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Starts the demo because a manager asks, also after a stop by hand or a failure.
 */
final readonly class StartDemoController
{
    public function __construct(private DemoRuns $runs, private PageActionResponder $responder) {}

    public function __invoke(DemoStartRequest $request): RedirectResponse
    {
        $this->runs->start($request->demo()->demoId);

        return $this->responder->back();
    }
}
