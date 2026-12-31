<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Commands\OpenTerminalQuestion\OpenTerminalQuestionCommand;
use Domain\Terminals\Commands\RecordTerminalUpdate\RecordTerminalUpdateCommand;
use Domain\Terminals\Commands\RecordTerminalUpdateQuestion\RecordTerminalUpdateQuestionCommand;
use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MenuNavigator;
use Domain\Terminals\Support\TerminalAccountChange;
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
        private MenuNavigator $menus,
        private TerminalAccountChange $accountChanges,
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

            foreach ($request->screenQuestion() as $question) {
                $this->commands->dispatch(new OpenTerminalQuestionCommand($chat->id, $question));
            }

            foreach ($request->updateQuestion() as $question) {
                $this->commands->dispatch(new RecordTerminalUpdateQuestionCommand($chat->id, $question));
            }

            $headers = $this->menus->headersFor($chat, $run, $request);

            if ($request->showsRefusedLogin() && $this->accountChanges->canUndoFor($run)) {
                $headers[TerminalSignRequest::WAY_BACK_HEADER] = 'yes';
            }

            if (! $request->namesFiles()) {
                continue;
            }

            // Every file of the bundle is read for it, so it is worked out once.
            $digest = $this->bundle->digest();
            $state = $request->updateState($digest);

            // The offer reads what was asked since the last sign, which this one then replaces.
            $previous = $this->terminals->stateOf($chat->driver_run_id)
                ->map(static fn (TerminalUpdateData $last): UpdateQuestion => $last->question)
                ->getOrElse(UpdateQuestion::NotAsked);

            $headers = [...$headers, ...$this->offers->headersFor($chat, $state, $digest)];
            $isGiven = array_key_exists(__('terminals.update_offer.question_header'), $headers);
            $state = $state->following($previous, $request->tellsUpdateQuestion(), $isGiven);

            // One that stands as at its last sign changes nothing, so no command runs for it.
            if (! $this->terminals->hasRenewed($chat->driver_run_id, $state)) {
                $this->commands->dispatch(new RecordTerminalUpdateCommand($chat->id, $state));
            }
        }

        return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
    }
}
