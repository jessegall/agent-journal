<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
        private CurrentActor $current,
    ) {}

    /**
     * Starts a chat about the script with its first message, on the newest account the user may use, and goes to it beside the editor.
     */
    public function __invoke(ScriptRequest $scriptRequest, StartScriptChatRequest $request): RedirectResponse
    {
        $script = $scriptRequest->record();

        $account = Account::query()->held()->allowedFor(
            $this->current->actor()->actorId(),
        )->newestFirst()->firstOrFail();

        $subject = RecordReference::of($script);
        $profile = new ScriptEditorProfile();
        $message = Option::fromValue($request->body());

        $conversation = $this->chat->createChat(
            $account->id,
            $script->name,
            $account->everydayModel()->key(),
            $account->lowestEffort()->key(),
            subject: new Some($subject),
            hiddenProfile: new Some($profile),
            message: $message,
            files: $request->files(),
        );

        return $this->redirect->route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $conversation->inbox->id,
        ]);
    }
}
