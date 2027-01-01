<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Entries\Dto\BulkReceiver;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AwayActorIds;
use Domain\Core\Agents\Resources\WorkMessageResource;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads which agents a message went to at once, and how far it came to each. All of them are read together.
 */
#[Scoped]
final readonly class BulkMessageReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private ActorResolver $actors,
        private AwayActorIds $away,
    ) {}

    /**
     * The receivers on each card among the marks, by the id of its mark and in the order they were written to; a card
     * whose messages are all deleted is left out.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, non-empty-list<BulkReceiver>>
     */
    public function receiversOf(Collection $marks): array
    {
        $cards = $marks->filter(static fn (ChatMark $mark): bool => $mark->isBulkMessage());

        if ($cards->isEmpty()) {
            return [];
        }

        $bulkIds = $cards->map(static fn (ChatMark $card): string => $card->bulkId())->values()->all();
        $onCards = ChatMark::query()->onCardsOf($bulkIds)->get();
        $receivers = $this->receiversOn($onCards);
        $byBulkId = [];

        foreach ($onCards as $mark) {
            foreach (Option::fromArraysValue($receivers, $mark->id) as $receiver) {
                $byBulkId[$mark->bulkId()][] = $receiver;
            }
        }

        return $cards
            ->filter(static fn (ChatMark $card): bool => isset($byBulkId[$card->bulkId()]))
            ->mapWithKeys(static fn (ChatMark $card): array => [$card->id => $byBulkId[$card->bulkId()]])
            ->all();
    }

    /**
     * The one receiver whose message this is; none when no chat shows it on a card.
     *
     * @param  string  $bulkId
     * @param  string  $messageId
     * @return Option<BulkReceiver>
     */
    public function receiverOf(string $bulkId, string $messageId): Option
    {
        $onCard = ChatMark::query()->onCardsOf([$bulkId])->get();
        $workMessages = $this->workMessagesOf($onCard);

        $marks = self::marksByMessage($onCard, $workMessages)->only($messageId)->values();

        return Option::fromValue(array_first($this->receiversAt($marks, $workMessages)));
    }

    /**
     * The receiver each of the marks on a card stands for, by the id of the mark; one whose message is gone is left out.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, BulkReceiver>
     */
    public function receiversOn(Collection $marks): array
    {
        return $this->receiversAt($marks, $this->workMessagesOf($marks));
    }

    /**
     * The chat that shows the card of the message; none for a message to one agent, and before the first is shown.
     *
     * @param  Option<string>  $bulkId
     * @return Option<string>
     */
    public function chatIdOf(Option $bulkId = new None()): Option
    {
        return $bulkId
            ->flatMap(static fn (string $id): Option => ChatMark::query()->bulkCards([$id])->option())
            ->map(static fn (ChatMark $card): string => $card->inbox_id);
    }

    /**
     * The receiver each mark on a card stands for, by the id of the mark: one for each message, and none for one that
     * is deleted.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @param  Collection<string, covariant WorkMessageResource>  $workMessages  what the marks of child agents show
     * @return array<string, BulkReceiver>
     */
    private function receiversAt(Collection $marks, Collection $workMessages): array
    {
        $marksByMessage = self::marksByMessage($marks, $workMessages);
        $messages = $this->messagesAt($marksByMessage);

        if ($messages->isEmpty()) {
            return [];
        }

        $readerIds = $this->readerIdsOf($messages);
        $awayIds = $this->agents->findMany(AgentFilters::forActors(array_values($readerIds)), $this->away);
        $receivers = [];

        foreach ($messages as $message) {
            $mark = $marksByMessage[$message->id];
            $actorId = $readerIds[$message->id];

            $receivers[$mark->id] = new BulkReceiver(
                $actorId,
                $message,
                MessageDelivery::of($message, in_array($actorId, $awayIds, true)),
                self::hrefOf($mark, $message, $workMessages),
            );
        }

        return $receivers;
    }

    /**
     * The messages of the marks as they stand for their writer.
     *
     * @param  Collection<string, ChatMark>  $marksByMessage
     * @return Collection<string, covariant MessageContract>
     */
    private function messagesAt(Collection $marksByMessage): Collection
    {
        $messages = [];

        foreach ($marksByMessage->groupBy('actor_id', preserveKeys: true) as $writerId => $written) {
            $filters = MessageFilters::all()
                ->only($written->keys()->values()->all())
                ->withDelivery($this->actors->actorOf((string) $writerId));

            foreach ($this->inboxes->findMessages($filters) as $message) {
                $messages[$message->id] = $message;
            }
        }

        return new Collection($messages);
    }

    /**
     * The agent each message is for, by the id of the message: the other one in its inbox. A message in an inbox
     * without another is for its writer.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return array<string, string>
     */
    private function readerIdsOf(Collection $messages): array
    {
        $filters = InboxFilters::all()->withMembers()->only($messages->pluck('inboxId')->unique()->values()->all());

        $members = $this->inboxes->findMany($filters)
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds());

        return $messages->map(static function (MessageContract $message) use ($members): string {
            $others = array_diff($members->get($message->inboxId, []), [$message->actorId]);

            return array_first($others) ?? $message->actorId;
        })->all();
    }

    /**
     * What the marks of child agents show, by its id.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return Collection<string, covariant WorkMessageResource>
     */
    private function workMessagesOf(Collection $marks): Collection
    {
        $ids = $marks->filter(static fn (ChatMark $mark): bool => $mark->isWorkMessage())
            ->map(static fn (ChatMark $mark): string => $mark->workMessageId())
            ->values()
            ->all();

        if ($ids === []) {
            return new Collection();
        }

        return $this->agents->findWorkMessages(WorkMessageFilters::all()->only($ids));
    }

    /**
     * The mark of each message, by the id of the message: the first when two marks stand for the same.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @param  Collection<string, covariant WorkMessageResource>  $workMessages
     * @return Collection<string, ChatMark>
     */
    private static function marksByMessage(Collection $marks, Collection $workMessages): Collection
    {
        $byMessage = [];

        foreach ($marks as $mark) {
            foreach (self::messageIdOf($mark, $workMessages) as $messageId) {
                $byMessage[$messageId] ??= $mark;
            }
        }

        return new Collection($byMessage);
    }

    /**
     * The message the mark stands for; none for one of a child agent that is gone.
     *
     * @param  ChatMark  $mark
     * @param  Collection<string, covariant WorkMessageResource>  $workMessages
     * @return Option<string>
     */
    private static function messageIdOf(ChatMark $mark, Collection $workMessages): Option
    {
        if ($mark->isMessageBox()) {
            return Option::fromValue($mark->firstMessagePosition()->id);
        }

        return Option::fromValue($workMessages->get($mark->workMessageId()))
            ->flatMap(static fn (WorkMessageResource $written): Option => $written->messageId);
    }

    /**
     * Where the talk with the agent opens beside the chat of the mark.
     *
     * @param  ChatMark  $mark
     * @param  MessageContract  $message
     * @param  Collection<string, covariant WorkMessageResource>  $workMessages
     * @return string
     */
    private static function hrefOf(ChatMark $mark, MessageContract $message, Collection $workMessages): string
    {
        if ($mark->isMessageBox()) {
            return TalkAddress::ofAgents($mark->inbox_id, $message->inboxId, $message->id);
        }

        return TalkAddress::ofChild($mark->inbox_id, $workMessages[$mark->workMessageId()]->agentId, $mark->id);
    }
}
