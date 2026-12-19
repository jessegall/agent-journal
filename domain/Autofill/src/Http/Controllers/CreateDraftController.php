<?php

declare(strict_types=1);

namespace Domain\Autofill\Http\Controllers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Data\DrafterChatData;
use Domain\Autofill\Http\Requests\CreateDraftRequest;
use Domain\Autofill\Models\Draft;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Uri;

/**
 * Hands a creation dialog's sentence to the actor's drafter and goes back to the page, whose dialog fills as the draft
 * does.
 */
final readonly class CreateDraftController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private Redirector $redirect,
        private UrlGenerator $urls,
    ) {}

    /**
     * Creates the draft in the drafter's chat, or in a new one on the newest held account, and goes back to the page with the draft in
     * its address.
     */
    public function __invoke(CreateDraftRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $data = $request->draft();
        $drafted = Draft::query()->ownedBy($actor->actorId())->withChat()->newestFirst()->option();
        $chatId = $drafted->flatMap(self::chatOf(?))->filter($this->isMemberChat($actor, ?));
        $newChat = $this->newChatUnless($chatId);
        $draft = $this->commands->dispatch(new CreateDraftCommand($data, $chatId, $newChat));

        $address = Uri::of($this->urls->previous())->withQuery([DialogDraftResolver::DRAFT => $draft->id]);

        return $this->redirect->to($address->value());
    }

    /**
     * The chat a new drafter would start in, on the newest account that holds a sign-in; none without one, or when the
     * drafter has a chat.
     *
     * @param  Option<string>  $chatId
     * @return Option<DrafterChatData>
     */
    private function newChatUnless(Option $chatId = new None()): Option
    {
        if ($chatId->isDefined()) {
            return new None();
        }

        $account = Account::query()->held()->newestFirst()->option();

        if ($account->isEmpty()) {
            return None::create();
        }

        return new Some(DrafterChatData::from($account->get()));
    }

    /**
     * Whether the actor is still a member of the chat, which is gone once it was deleted or left.
     */
    private function isMemberChat(Actor $actor, string $chatId): bool
    {
        return $this->inboxes->find($chatId, InboxFilters::forActor($actor))->isDefined();
    }

    /**
     * The chat an earlier draft's drafter answered in.
     *
     * @param  Draft  $draft
     * @return Option<string>
     */
    private static function chatOf(Draft $draft): Option
    {
        return $draft->inbox_id;
    }
}
