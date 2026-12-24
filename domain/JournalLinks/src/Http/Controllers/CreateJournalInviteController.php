<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Http\Requests\JournalInviteStoreRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Makes an invite of the signed-in user. Its link is given to the page once.
 */
final readonly class CreateJournalInviteController
{
    /**
     * What the page reads the invite and its link by, once.
     */
    public const string MADE = 'madeJournalInvite';

    public function __construct(private CommandBus $commands, private PageActionResponder $responses) {}

    /**
     * Makes the invite and gives the page its link.
     */
    public function __invoke(JournalInviteStoreRequest $request): RedirectResponse
    {
        $made = $this->commands->dispatch(new CreateJournalInviteCommand($request->invite()));

        return $this->responses->backWithValue(self::MADE, $made->toArray());
    }
}
