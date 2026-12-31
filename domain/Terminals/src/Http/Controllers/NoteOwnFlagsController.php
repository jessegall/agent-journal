<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\NoteOwnFlags\NoteOwnFlagsCommand;
use Domain\Terminals\Http\Requests\NoteOwnFlagsRequest;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Response;

/**
 * Takes the report of a launcher that its driver starts with flags of its user's own, which a start without the
 * terminal would leave out.
 */
final readonly class NoteOwnFlagsController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Has the chat of the run keep it.
     */
    public function __invoke(NoteOwnFlagsRequest $request): Response
    {
        $chat = TerminalChat::query()->forRun($request->run()->id)->firstOrFail();

        $this->commands->dispatch(new NoteOwnFlagsCommand($chat->id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
