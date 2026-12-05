<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Problems\Commands\RequestProblemHelp\RequestProblemHelpCommand;
use Domain\Problems\Http\Requests\RequestProblemHelpRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The owner hands a problem to an agent; the page gets back the conversation it went to.
 */
final readonly class RequestProblemHelpController
{
    #[Dispatches(RequestProblemHelpCommand::class)]
    public function __invoke(
        RequestProblemHelpRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $conversationUrl = $commands->run($request->toData()->command());

        return $responses->backWith('problemConversationUrl', $conversationUrl);
    }
}
