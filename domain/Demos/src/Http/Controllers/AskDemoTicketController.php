<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Demos\Commands\IssueDemoTicket\IssueDemoTicketCommand;
use Domain\Demos\Http\Requests\DemoTicketRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Gives the page of a running demo the one-time code it sends to the demo's address.
 */
final readonly class AskDemoTicketController
{
    public const string ANSWER = 'demoTicket';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(DemoTicketRequest $request): RedirectResponse
    {
        $ticket = $this->commands->dispatch(new IssueDemoTicketCommand(
            $request->demo()->demoId,
            $request->session()->getId(),
            $request->getSchemeAndHttpHost(),
        ));

        return $this->responder->backWithValue(self::ANSWER, $ticket);
    }
}
