<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Http\Requests\StartScriptChatRequest;
use Domain\Scripts\Support\ScriptEditorProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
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

        $conversation = $this->chat->startSubjectChat(
            RecordReference::of($script),
            $script->name,
            new ScriptEditorProfile(),
            $request->body(),
            $request->files(),
        );

        return $this->redirect->route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $conversation->inbox->id,
        ]);
    }
}
