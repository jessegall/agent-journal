<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\StartSubjectChat\StartSubjectChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\CreateChatMessageData;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Chat\Support\ProfileAccountResolver;
use Domain\Chat\Support\ScriptEditorProfile;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\ScriptsDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ScriptsDomain::class)]
final readonly class StartScriptChatController
{
    public function __construct(
        private CommandBus $commands,
        private ProfileAccountResolver $accounts,
        private Redirector $redirect,
    ) {}

    /**
     * Starts a chat about the script with its first message, and goes to it beside the editor.
     */
    public function __invoke(ScriptRequest $scriptRequest, WriteChatMessageRequest $request): RedirectResponse
    {
        $script = $scriptRequest->record();
        $message = CreateChatMessageData::from(['body' => $request->body(), 'files' => $request->files()]);
        $chat = $this->commands->dispatch($this->startOf($script, $message));

        return $this->redirect->route('scripts.chat.show', ['script' => $script->id, 'inbox' => $chat->id]);
    }

    /**
     * The command that starts the chat of the script on the account its profile runs on.
     */
    private function startOf(Script $script, CreateChatMessageData $message): StartSubjectChatCommand
    {
        $profile = CreateProfileData::from(ScriptEditorProfile::values());
        $chosen = $this->accounts->resolve($profile);
        $subject = RecordReference::of($script);

        $chat = CreateChatData::from([
            'label' => $script->name,
            'model' => $chosen->model,
            'effort' => $chosen->effort,
        ]);

        return new StartSubjectChatCommand(
            $chosen->accountId,
            $subject,
            ScriptEditorProfile::KEY,
            $profile,
            $chat,
            $message,
        );
    }
}
