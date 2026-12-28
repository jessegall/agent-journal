<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Dto\ChatStartRequest;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Chat\Models\ChatStartReceipt;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Remembers which chat a request with a key started, and gives that chat when the same request comes again.
 */
final readonly class ChatStartReceipts
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The chat the same request of this actor started before; none for a new one. Refused under a key that started a chat
     * with other choices, and once the chat is gone for its user.
     *
     * @param  Actor  $actor
     * @param  Actor  $user  the user of the chat
     * @param  Option<ChatStartRequest>  $request  none for a request without a key, which always starts a chat
     * @return Option<StartedChatData>
     */
    public function previousOf(Actor $actor, Actor $user, Option $request = new None()): Option
    {
        foreach ($request as $asked) {
            foreach (ChatStartReceipt::query()->forActor($actor)->forRequest($asked)->option() as $receipt) {
                $receipt->assertSameInput($asked);

                return new Some($this->chatOf($receipt, $user));
            }
        }

        return new None();
    }

    /**
     * Keeps the chat for the request; nothing for one without a key.
     *
     * @param  Actor  $actor
     * @param  StartedChatData  $chat
     * @param  Option<ChatStartRequest>  $request
     * @return void
     */
    public function keep(Actor $actor, StartedChatData $chat, Option $request = new None()): void
    {
        foreach ($request as $asked) {
            ChatStartReceipt::create($actor, $asked, $chat);
        }
    }

    /**
     * The chat of the receipt, for a user who is still in it.
     */
    private function chatOf(ChatStartReceipt $receipt, Actor $user): StartedChatData
    {
        $filters = InboxFilters::all()->withMembers()->only($receipt->inbox_id);

        $inbox = $this->inboxes->findFirst($filters)
            ->filter(static fn (InboxContract $inbox): bool => in_array($user->actorId(), $inbox->memberActorIds(), true))
            ->getOrThrow(ChatStartRefused::chatGone());

        return StartedChatData::from([
            'agentActorId' => $receipt->agent_actor_id,
            'inbox' => $inbox,
            'placement' => $receipt->placement,
        ]);
    }
}
