<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Http\Requests\StartScriptChatRequest;
use Domain\Scripts\Support\ScriptEditorProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StartScriptChatController
{
    public function __construct(
        private ChatApi $chat,
        private Redirector $redirect,
    ) {}

    /**
     * Starts a chat about the script with its first message, and goes to it beside the editor.
     */
    public function __invoke(ScriptRequest $scriptRequest, StartScriptChatRequest $request): RedirectResponse
    {
        $script = $scriptRequest->record();

        $chatId = $this->chat->startSubjectChat(
            RecordReference::of($script),
            $script->name,
            ScriptEditorProfile::KEY,
            ScriptEditorProfile::values(),
            $request->body(),
            $request->files(),
        );

        return $this->redirect->route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $chatId,
        ]);
    }
}
