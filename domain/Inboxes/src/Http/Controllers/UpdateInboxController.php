<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Inboxes\Http\Requests\UpdateInboxRequest;
use Domain\Inboxes\InboxesStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Rename action of an inbox's reader.
 */
final readonly class UpdateInboxController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Renames the inbox and goes back to the page, saying it is saved.
     */
    public function __invoke(UpdateInboxRequest $request): RedirectResponse
    {
        $updated = $this->inboxes->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->savedNotice());
    }
}
