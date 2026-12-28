<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Commands\RecordTerminalUpdate\RecordTerminalUpdateCommand;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Illuminate\Http\Response;

/**
 * Keeps the terminal chat of the run connected after a sign from its driver.
 */
final readonly class SignTerminalChatController
{
    public function __construct(
        private CommandBus $commands,
        private TerminalBundle $bundle,
        private TerminalUpdateOffer $offers,
        private TerminalUpdateLog $terminals,
    ) {}

    /**
     * No content once the chat of the run is kept connected, with what the journal offers the terminal in the headers; a
     * run of no terminal chat changes nothing.
     */
    public function __invoke(TerminalSignRequest $request): Response
    {
        $run = ActAsDriverRun::runOf($request);
        $headers = [];

        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            $this->commands->dispatch(new RenewTerminalChatConnectionCommand($chat->id));

            if ($request->endsQuestion()) {
                $this->commands->dispatch(new EndTerminalQuestionCommand($chat->id));
            }

            foreach ($request->updateState($this->bundle) as $state) {
                // The offer reads what was asked since the last sign, which this one then replaces.
                $headers = $this->offers->headersFor($chat, $state);

                $this->recordUpdate($chat, $state);
            }
        }

        return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
    }

    /**
     * Records how the terminal stands; one that stands as at its last sign is only kept for longer.
     */
    private function recordUpdate(TerminalChat $chat, TerminalUpdateData $state): void
    {
        if ($this->terminals->holds($chat->driver_run_id, $state)) {
            $this->terminals->note($chat->driver_run_id, $state);

            return;
        }

        $this->commands->dispatch(new RecordTerminalUpdateCommand($chat->id, $state));
    }
}
