<?php

declare(strict_types=1);

namespace App\Http\Controllers\Runtimes;

use App\Bus\Attributes\Dispatches;
use App\Http\Requests\Web\HoldReleaseRequest;
use App\Http\Responses\Processes\ReviewResponses;
use App\Sessions\Commands\ResumeAgent\ResumeAgentCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner releases the interrupt or call for attention shown on a runtime; a refusal is shown on the page.
 */
final readonly class ResumeRuntimeController
{
    #[Dispatches(ResumeAgentCommand::class)]
    public function __invoke(HoldReleaseRequest $request, ReviewResponses $review): RedirectResponse
    {
        return $review->run(new ResumeAgentCommand(
            $request->agentId(),
            $request->sessionId(),
            $request->hold(),
            $request->reason(),
        ));
    }
}
