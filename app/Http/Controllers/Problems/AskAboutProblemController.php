<?php

declare(strict_types=1);

namespace App\Http\Controllers\Problems;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Problems\AskAboutProblemRequest;
use App\Http\Responses\PageActionResponses;
use App\Problems\Commands\AskAboutProblem\AskAboutProblemCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner hands a problem to an agent; the page gets back the conversation it went to.
 */
final readonly class AskAboutProblemController
{
    #[Dispatches(AskAboutProblemCommand::class)]
    public function __invoke(
        AskAboutProblemRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $conversationUrl = $commands->run($request->toData()->command());

        return $responses->backWith('problemConversationUrl', $conversationUrl);
    }
}
