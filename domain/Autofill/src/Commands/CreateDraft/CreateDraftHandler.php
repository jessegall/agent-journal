<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\CreateDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use Domain\Autofill\Models\Draft;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

#[Handles(CreateDraftCommand::class)]
final readonly class CreateDraftHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private ChatApi $chat) {}

    /**
     * Creates the draft in the chat of the actor's drafter, or in a new one, and writes the drafter in it.
     */
    public function handle(CreateDraftCommand $command, Actor $actor): Draft
    {
        $chat = $this->chatOf($actor);
        $draft = Draft::create($actor, $chat, $command->data);

        foreach ($chat as $inbox) {
            $this->writeDrafter($inbox->id, $draft);
        }

        return $draft;
    }

    /**
     * The chat the drafter goes on in, or a new one; none without either.
     *
     * @param  Actor  $actor
     * @return Option<InboxContract>
     */
    private function chatOf(Actor $actor): Option
    {
        $last = $this->lastChatOf($actor);

        if ($last->isDefined()) {
            return $last;
        }

        return $this->newChat($actor);
    }

    /**
     * The chat the drafter answered the actor in last; none before the first draft, or once the actor left the chat or
     * it was deleted.
     *
     * @param  Actor  $actor
     * @return Option<InboxContract>
     */
    private function lastChatOf(Actor $actor): Option
    {
        $drafted = Draft::query()->ownedBy($actor->actorId())->withChat()->newestFirst()->option();
        $chatId = $drafted->flatMap(static fn (Draft $draft): Option => $draft->inbox_id);

        return $chatId->flatMap(fn (string $inboxId): Option => Option::fromValue(
            $this->inboxes->findMany(InboxFilters::forActor($actor)->only($inboxId))->first(),
        ));
    }

    /**
     * A new chat of the drafter on the newest account the actor may use; none without one.
     *
     * @param  Actor  $actor
     * @return Option<InboxContract>
     */
    private function newChat(Actor $actor): Option
    {
        $account = Account::query()->held()->allowedFor($actor->actorId())->newestFirst()->option();

        return $account->map($this->startChat(...));
    }

    /**
     * Writes the drafter its prompt in the chat.
     */
    private function writeDrafter(string $inboxId, Draft $draft): void
    {
        $this->inboxes->send($inboxId, $draft->prompt());
    }

    /**
     * Starts the drafter's chat on the account's cheapest model and lowest effort, working in no project, and gives back
     * its inbox.
     */
    private function startChat(Account $account): InboxContract
    {
        $provider = $account->provider;

        $conversation = $this->chat->createChat(
            $account->id,
            label: __('autofill.commands.create_draft.drafter'),
            model: $provider->cheapestModel()->key(),
            effort: $provider->lowestEffort()->key(),
        );

        return $conversation->inbox;
    }
}
