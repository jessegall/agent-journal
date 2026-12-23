<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Response;

/**
 * Keeps the terminal chat of the run connected after a sign from its driver.
 */
final readonly class SignTerminalChatController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * No content once the chat of the run is kept connected; a run of no terminal chat changes nothing.
     */
    public function __invoke(TerminalSignRequest $request): Response
    {
        $run = ActAsDriverRun::runOf($request);

        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            $this->commands->dispatch(new RenewTerminalChatConnectionCommand($chat->id));
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
