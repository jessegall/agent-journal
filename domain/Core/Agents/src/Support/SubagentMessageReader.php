<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\SubagentMessageFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Reads what agents and their subagents wrote each other.
 */
final readonly class SubagentMessageReader
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * What the filters find, by its id, in their order; one whose message was deleted is left out.
     *
     * @param  SubagentMessageFilters  $filters
     * @return array<string, SubagentMessageContent>
     */
    public function contentsFound(SubagentMessageFilters $filters): array
    {
        return $this->contentsAmong($filters->recordsOf(SubagentMessage::query())->values());
    }

    /**
     * The text of each one kept, by its id; one whose message was deleted is left out.
     *
     * @param  Collection<int, SubagentMessage>  $kept
     * @return array<string, SubagentMessageContent>
     */
    private function contentsAmong(Collection $kept): array
    {
        $inboxMessages = $this->messagesOf($kept);
        $contents = [];

        foreach ($kept as $message) {
            $linked = $message->message_id->flatMap(
                static fn (string $id): Option => Option::fromValue($inboxMessages->get($id)),
            );

            $isDeleted = $message->message_id->isDefined() && $linked->isEmpty();

            if (! $isDeleted) {
                $text = $linked->map(
                    static fn (MessageContract $original): string => $original->body,
                )->orElse($message->body);

                $requestsAnswer = $linked->map(static fn (MessageContract $original): bool => $original->requestsAnswer)->getOrElse(false);

                $contents[$message->id] = SubagentMessageContent::of($message, $text, $requestsAnswer);
            }
        }

        return $contents;
    }

    /**
     * Each linked message by its id, without marking it read.
     *
     * @param  Collection<int, SubagentMessage>  $kept
     * @return Collection<string, covariant MessageContract>
     */
    private function messagesOf(Collection $kept): Collection
    {
        $messageIds = $kept->flatMap(
            static fn (SubagentMessage $message): array => [...$message->message_id],
        )->values()->all();

        if ($messageIds === []) {
            return new Collection();
        }

        $filters = MessageFilters::acrossInboxes()->only($messageIds);

        return $this->current->withoutActor(fn (): Collection => $this->inboxes->findMessages($filters));
    }
}
