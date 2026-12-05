<?php

declare(strict_types=1);

namespace App\Http\Controllers\Problems;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Problems\RequestAboutProblemRequest;
use App\Http\Responses\PageActionResponses;
use App\Problems\Commands\RequestAboutProblem\RequestAboutProblemCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner hands a problem to an agent; the page gets back the conversation it went to.
 */
final readonly class RequestAboutProblemController
{
    #[Dispatches(RequestAboutProblemCommand::class)]
    public function __invoke(
        RequestAboutProblemRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $conversationUrl = $commands->run($request->toData()->command());

        return $responses->backWith('problemConversationUrl', $conversationUrl);
    }
}
