<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Artifacts\Commands\TakePlayTicket\TakePlayTicketCommand;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Http\Play\PlayAnswer;
use Domain\Artifacts\Http\Play\PlayPages;
use Domain\Artifacts\Http\Requests\OpenPlayPageRequest;
use Domain\Artifacts\Support\PlayBrowser;

/**
 * Takes the one-time code of a press on Play and gives the small page of the door, which the journal shows in a frame.
 * That code is the only key: the door reads no cookie and no sign-in.
 */
final readonly class OpenPlayPageController
{
    public function __construct(private CommandBus $commands, private PlayPages $pages, private PlayBrowser $browser) {}

    /**
     * @param  OpenPlayPageRequest  $request
     * @return PlayAnswer
     */
    public function __invoke(OpenPlayPageRequest $request): PlayAnswer
    {
        if (! $request->isFromAnotherSite() || ! $this->browser->mayPlay($request->brands())) {
            return PlayAnswer::refused();
        }

        foreach ($request->ticket() as $sent) {
            return $this->openedPage($request, $sent);
        }

        return PlayAnswer::refused();
    }

    /**
     * The page the one-time code opens; refused when it opens none.
     */
    private function openedPage(OpenPlayPageRequest $request, string $sent): PlayAnswer
    {
        $entry = $this->commands->dispatch(new TakePlayTicketCommand(
            $sent,
            PlayTicketType::Page,
            $request->senderOrigin(),
            $request->getSchemeAndHttpHost(),
        ));

        foreach ($entry as $opened) {
            foreach ($opened->frameTicket as $ticket) {
                return $this->pages->page($ticket, $opened->journalOrigin);
            }
        }

        return PlayAnswer::refused();
    }
}
