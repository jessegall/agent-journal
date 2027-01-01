<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Paginated;
use Domain\Core\Agents\Contracts\AwaitedAnswerSource;
use Domain\Core\Agents\Dto\AwaitedAnswer;
use Domain\Core\Agents\Dto\AwaitedAnswers;
use Domain\Core\Agents\Dto\MessageWriter;
use Domain\Core\Agents\Messages\MessageWriterReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\InboxMemberContract;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Str;
use Override;

/**
 * The messages of an agent that asked for an answer and got no reply.
 */
final readonly class AwaitedMessageSource implements AwaitedAnswerSource
{
    /**
     * How many characters of a message its line shows at most.
     */
    private const int CHARACTER_LIMIT = 200;

    public function __construct(private InboxesApi $inboxes, private MessageWriterReader $writers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitedBy(Actor $actor, int $most): AwaitedAnswers
    {
        $filters = MessageFilters::all()->writtenBy($actor)->awaitingAnswer($actor)->first($most);
        $page = $this->inboxes->findMessages($filters, new Paginated($most));
        $messages = $page->items();

        if ($messages === []) {
            return new AwaitedAnswers([], 0);
        }

        $names = $this->namesPerInbox($actor, array_column($messages, 'inboxId'));
        $answers = [];

        foreach ($messages as $message) {
            $answers[] = self::answerOf($message, $names[$message->inboxId] ?? __('agents.overview.awaited_nobody'));
        }

        return new AwaitedAnswers($answers, $page->total());
    }

    /**
     * Who else is in each of the inboxes, by the inbox's id; one from outside this journal is named as that.
     *
     * @param  Actor  $actor
     * @param  list<string>  $inboxIds
     * @return array<string, string>
     */
    private function namesPerInbox(Actor $actor, array $inboxIds): array
    {
        $members = $this->inboxes->findMembers(InboxMemberFilters::inInbox(array_values(array_unique($inboxIds))))
            ->reject(static fn (InboxMemberContract $member): bool => $member->actorId === $actor->actorId());

        $writers = $this->writers->writersOf($members->pluck('actorId')->unique()->values()->all());
        $names = array_map(self::nameOf(...), $writers);

        return $members->groupBy('inboxId')
            ->map(static fn ($inOne): string => $inOne->map(
                static fn (InboxMemberContract $member): string => $names[$member->actorId],
            )->implode(', '))
            ->all();
    }

    /**
     * The name of the member, or what says it is from outside this journal.
     */
    private static function nameOf(MessageWriter $writer): string
    {
        if ($writer->isOutside()) {
            return $writer->label;
        }

        return $writer->name;
    }

    /**
     * The line of the message, with its first words on one line.
     */
    private static function answerOf(MessageContract $message, string $names): AwaitedAnswer
    {
        $line = __('agents.overview.awaited_message', [
            'number' => $message->number,
            'message' => $message->id,
            'time' => $message->createdAt->toIso8601String(),
            'names' => $names,
            'words' => Str::limit(Str::squish($message->body), self::CHARACTER_LIMIT, '…'),
        ]);

        return new AwaitedAnswer($message->createdAt, $line);
    }
}
