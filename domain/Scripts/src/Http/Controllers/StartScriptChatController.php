<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Requests\StartScriptChatRequest;
use Domain\Scripts\Support\ScriptEditorSetup;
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
        private ScriptEditorSetup $setup,
        private AccountsApi $accounts,
    ) {}

    /**
     * Starts a chat about the script with its first message, on the newest account the user may use, and goes to it beside the editor.
     */
    public function __invoke(StartScriptChatRequest $request): RedirectResponse
    {
        $script = $request->record();

        $newest = $this->accounts->findFirst(AccountFilters::readyFor($this->current->actor()->actorId()));
        $account = $newest->getOrCall(static fn (): never => abort(404));
        $models = $account->provider->models();

        $subject = RecordReference::of($script);
        $message = Option::fromValue($request->body())->map(FirstMessageData::new(?, $request->files()));
        $chat = CreateChatData::new(
            $script->name,
            $models->everyday()->key(),
            $models->lowestEffort()->key(),
        );

        $conversation = $this->chat->createChat(
            $account->id,
            $chat,
            new Some($subject),
            new Some($this->setup),
            $message,
        );

        return $this->redirect->route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $conversation->inbox->id,
        ]);
    }
}
