<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Contracts\MessageCue;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Enums\MessageFeature;
use App\Engine\Triggers\Events\WordsShown;
use App\Engine\Triggers\SpokenWords;
use Domain\Core\Agents\Dto\MessageWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the words of the messages an agent is shown, for whatever listens to words; nothing is read while nothing does.
 */
#[Scoped]
final readonly class ShownWordsReader
{
    public function __construct(
        private Journal $journal,
        private InboxesApi $inboxes,
        private MessageWriterReader $writers,
        private ActorResolver $actors,
    ) {}

    /**
     * The lines that go with the messages as they are written for the reader.
     *
     * @param  string  $actorId
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  array<string, MessageWriter>  $writers
     * @param  Option<MessageRoom>  $room  for the answer of a hook, which cuts long words off; none for whole messages
     * @return list<string>
     */
    public function cuesFor(string $actorId, Collection $messages, array $writers, Option $room = new None()): array
    {
        $cues = $this->cues();

        if ($cues === []) {
            return [];
        }

        $shown = self::factsOf($actorId, $messages, $writers, $room);
        $lines = [];

        foreach ($cues as $cue) {
            array_push($lines, ...$cue->lineFor($actorId, $shown));
        }

        return $lines;
    }

    /**
     * That the agent was shown these messages; none when nothing listens to words or none of them is another's.
     *
     * @param  string  $actorId
     * @param  list<string>  $messageIds
     * @param  Option<MessageRoom>  $room  for the answer of a hook, which cuts long words off; none for whole messages
     * @return list<WordsShown>
     */
    public function shownTo(string $actorId, array $messageIds, Option $room = new None()): array
    {
        if ($messageIds === [] || $this->cues() === []) {
            return [];
        }

        $filters = MessageFilters::all()->only($messageIds)->forActor($this->actors->actorOf($actorId))->withQuoteAndFiles();
        $messages = $this->inboxes->findMessages($filters);
        $writerIds = $messages->pluck('actorId')->unique()->values()->all();
        $shown = self::factsOf($actorId, $messages, $this->writers->writersOf($writerIds), $room);

        if ($shown === []) {
            return [];
        }

        return [new WordsShown($actorId, $shown)];
    }

    /**
     * Whatever listens to the words of shown messages.
     *
     * @return list<MessageCue>
     */
    private function cues(): array
    {
        return $this->journal->extensions()->implementing(MessageCue::class)->make();
    }

    /**
     * The words the agent is shown of each message it did not write, with who wrote them.
     *
     * @param  string  $actorId
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  array<string, MessageWriter>  $writers
     * @param  Option<MessageRoom>  $room
     * @return list<MessageFacts>
     */
    private static function factsOf(string $actorId, Collection $messages, array $writers, Option $room = new None()): array
    {
        $facts = [];

        foreach ($messages as $message) {
            if ($message->actorId === $actorId) {
                continue;
            }

            $body = $room->map(static fn (MessageRoom $limits): string => $limits->shownPartOf($message))
                ->getOrElse($message->body);

            $sender = $writers[$message->actorId]->sender;

            $facts[] = new MessageFacts($actorId, SpokenWords::of($body), $sender, self::featuresOf($message));
        }

        return $facts;
    }

    /**
     * What the message has besides its words.
     *
     * @param  MessageContract  $message
     * @return list<MessageFeature>
     */
    private static function featuresOf(MessageContract $message): array
    {
        return array_values(array_filter([
            $message->repliesToMessageId->isDefined() ? MessageFeature::Reply : null,
            $message->requestsAnswer ? MessageFeature::NeedsAnswer : null,
            $message->attachedUploads()->isNotEmpty() ? MessageFeature::HasFile : null,
        ]));
    }
}
