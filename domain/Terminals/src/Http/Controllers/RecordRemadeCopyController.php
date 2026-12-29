<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\RecordRemadeCopy\RecordRemadeCopyCommand;
use Domain\Terminals\Http\Requests\RecordRemadeCopyRequest;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Response;

/**
 * Takes the report of a launcher that made its chat's copy of the project anew, which then holds nothing set up.
 */
final readonly class RecordRemadeCopyController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Has the chat of the run count its new copy.
     */
    public function __invoke(RecordRemadeCopyRequest $request): Response
    {
        $chat = TerminalChat::query()->forRun($request->run()->id)->firstOrFail();

        $this->commands->dispatch(new RecordRemadeCopyCommand($chat->id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
