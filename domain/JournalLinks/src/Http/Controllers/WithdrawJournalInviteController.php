<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Http\Requests\JournalInviteWithdrawRequest;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Http\RedirectResponse;

/**
 * Withdraws an invite of the signed-in user, or any invite for an owner of the journal.
 */
#[Policy(JournalInvite::class, Authorize::Delete)]
final readonly class WithdrawJournalInviteController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responses) {}

    /**
     * Closes the invite and goes back to the page.
     */
    public function __invoke(JournalInviteWithdrawRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new WithdrawJournalInviteCommand($request->recordId()));

        return $this->responses->backWithNotice(__('journal-links.invite.withdrawn'));
    }
}
