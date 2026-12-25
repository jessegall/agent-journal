<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use Closure;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives what agents and their subagents wrote each other with its text as it is now, by its id; one whose message was
 * deleted is left out.
 *
 * @implements ResultFormat<Collection<string, SubagentMessageContent>>
 */
final readonly class SubagentMessageContents implements ResultFormat
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, SubagentMessage> $kept
         */
        $kept = $filters->recordsOf($query);

        return new Collection($this->contentsAmong($kept->values()));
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

                $requestsAnswer = $linked->map(
                    static fn (MessageContract $original): bool => $original->requestsAnswer,
                )->getOrElse(false);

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

        $filters = MessageFilters::all()->only($messageIds);

        return $this->inboxes->findMessages($filters);
    }
}
