<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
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
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $script = $request->record();
        $chatIds = $this->links->idsLinkedTo(RecordReference::of($script), Inbox::class);
        $newest = Option::fromValue($this->inboxes->findMany(InboxFilters::forActor($this->current->actor())->only($chatIds)->limit(1))->first());

        foreach ($newest as $inbox) {
            return $this->redirect->route('scripts.chat.show', [
                'script' => $script->id,
                'inbox' => $inbox->id,
            ]);
        }

        return $this->redirect->route('scripts.chat.start', $script->id);
    }
}
