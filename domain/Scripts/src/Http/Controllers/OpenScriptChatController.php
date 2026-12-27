<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Requests\ScriptChatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class OpenScriptChatController
{
    public function __construct(
        private LinkReader $links,
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes to the newest chat about the script, or to the box that starts one.
     */
    public function __invoke(ScriptChatRequest $request): RedirectResponse
    {
        $script = $request->record();
        $chatIds = $this->links->idsWithSubject(RecordReference::of($script), Inbox::class);

        $filters = InboxFilters::forActor($this->current->actor())->only($chatIds)->limit(1);

        foreach ($this->inboxes->findMany($filters) as $inbox) {
            return $this->redirect->route('scripts.chat.show', [
                'script' => $script->id,
                'inbox' => $inbox->id,
            ]);
        }

        return $this->redirect->route('scripts.chat.start', $script->id);
    }
}
