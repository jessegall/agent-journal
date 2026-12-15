<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class OpenScriptChatController
{
    public function __construct(
        private ChatApi $chat,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes to the newest chat about the script, or to the box that starts one.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $script = $request->record();
        $chatId = $this->chat->newestChatIdOf(RecordReference::of($script), $this->current->actor());

        foreach ($chatId as $inboxId) {
            return $this->redirect->route('scripts.chat.show', ['script' => $script->id, 'inbox' => $inboxId]);
        }

        return $this->redirect->route('scripts.chat.start', $script->id);
    }
}
