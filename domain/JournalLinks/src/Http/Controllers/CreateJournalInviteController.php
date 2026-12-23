<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Http\Requests\JournalInviteStoreRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\ResponseFactory;

/**
 * Makes an invite of the signed-in user.
 */
final readonly class CreateJournalInviteController
{
    /**
     * What the next page reads the link by, once.
     */
    private const string MADE = 'journalInviteLink';

    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responses,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Makes the invite and gives the next page its link.
     */
    public function __invoke(JournalInviteStoreRequest $request): RedirectResponse
    {
        $made = $this->commands->dispatch(new CreateJournalInviteCommand($request->invite()));

        $this->inertia->flash(self::MADE, $made->link);

        return $this->responses->backWithNotice(__('journal-links.invite.created'));
    }
}
