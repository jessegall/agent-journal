<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\WithdrawTerminalChatContinuation\WithdrawTerminalChatContinuationCommand;
use Domain\Terminals\Http\Requests\WithdrawTerminalChatContinuationRequest;
use Illuminate\Http\Response;

/**
 * A terminal whose user left the screen on which it waited to go on with a chat.
 */
final readonly class WithdrawTerminalChatContinuationController
{
    public function __construct(private CurrentActor $current, private CommandBus $commands) {}

    /**
     * Ends the wait of the terminal.
     */
    public function __invoke(WithdrawTerminalChatContinuationRequest $request): Response
    {
        $command = new WithdrawTerminalChatContinuationCommand($request->chat()->id, $request->secretDigest());

        $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
