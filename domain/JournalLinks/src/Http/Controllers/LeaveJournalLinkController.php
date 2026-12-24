<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Http\Requests\JournalLinkLeaveRequest;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Http\RedirectResponse;

/**
 * Stops sharing a chat of the signed-in user with another journal.
 */
#[Policy(JournalLink::class, Authorize::Delete)]
final readonly class LeaveJournalLinkController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responses) {}

    /**
     * Leaves and goes back to the page.
     */
    public function __invoke(JournalLinkLeaveRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new LeaveJournalLinkCommand($request->recordId()));

        return $this->responses->backWithNotice(__('journal-links.link.left'));
    }
}
