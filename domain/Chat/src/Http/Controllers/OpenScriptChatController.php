<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Support\RecordChatReader;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\ScriptsDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ScriptsDomain::class)]
final readonly class OpenScriptChatController
{
    public function __construct(
        private RecordChatReader $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes to the newest chat about the script, or to the box that starts one.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $script = $request->record();
        $chat = $this->chats->newestOf(RecordReference::of($script), $this->current->actor());

        foreach ($chat as $found) {
            return $this->redirect->route('scripts.chat.show', ['script' => $script->id, 'inbox' => $found->id]);
        }

        return $this->redirect->route('scripts.chat.start', $script->id);
    }
}
