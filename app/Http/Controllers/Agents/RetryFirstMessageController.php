<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\RetryFirstMessage\RetryFirstMessageCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Has a new conversation's failed first message sent again, once, and returns to the page.
 */
final readonly class RetryFirstMessageController
{
    #[Dispatches(RetryFirstMessageCommand::class)]
    public function __invoke(string $agent, CommandBus $commands, PageActionAnswers $answers): RedirectResponse
    {
        $commands->run(new RetryFirstMessageCommand($agent));

        return $answers->back();
    }
}
