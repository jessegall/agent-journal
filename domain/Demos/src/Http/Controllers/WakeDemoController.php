<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Http\Responses\PageActionResponder;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Http\Requests\DemoWakeRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Wakes the demo a visit or a press asks for; one stopped by hand stays stopped.
 */
final readonly class WakeDemoController
{
    public function __construct(private DemoRuns $runs, private PageActionResponder $responder) {}

    public function __invoke(DemoWakeRequest $request): RedirectResponse
    {
        $this->runs->wake($request->demo()->demoId);

        return $this->responder->back();
    }
}
