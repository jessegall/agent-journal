<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use Closure;
use Domain\Core\Agents\Dto\WorkMessageContent;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives what agents and their child agents wrote each other with its text as it is now, by its id; one whose message
 * was deleted is left out.
 *
 * @implements ResultFormat<Collection<string, WorkMessageContent>>
 */
#[Scoped]
final readonly class WorkMessageContents implements ResultFormat
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, WorkMessage> $kept
         */
        $kept = $filters->recordsOf($query);

        return new Collection($this->contentsAmong($kept->values()));
    }

    /**
     * The text of each one kept, by its id; one whose message was deleted is left out.
     *
     * @param  Collection<int, WorkMessage>  $kept
     * @return array<string, WorkMessageContent>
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

                $answered = $linked->flatMap(self::bulkMessageAnsweredBy(...));

                $contents[$message->id] = WorkMessageContent::of($message, $text, $requestsAnswer, $answered);
            }
        }

        return $contents;
    }

    /**
     * The message to several agents the message answers; none when it answers none, or one to its reader alone.
     *
     * @param  MessageContract  $message
     * @return Option<MessageContract>
     */
    private static function bulkMessageAnsweredBy(MessageContract $message): Option
    {
        return $message->quotedMessage()
            ->filter(static fn (MessageContract $answered): bool => $answered->bulkId->isDefined());
    }

    /**
     * Each linked message by its id, without marking it read.
     *
     * @param  Collection<int, WorkMessage>  $kept
     * @return Collection<string, covariant MessageContract>
     */
    private function messagesOf(Collection $kept): Collection
    {
        $messageIds = $kept->flatMap(
            static fn (WorkMessage $message): array => [...$message->message_id],
        )->values()->all();

        if ($messageIds === []) {
            return new Collection();
        }

        $filters = MessageFilters::all()->only($messageIds)->withQuote();

        return $this->inboxes->findMessages($filters);
    }
}
