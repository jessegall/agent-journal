<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\AgentSessionReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Writes what an agent missed in an inbox while it worked with another driver, for the first turn it is back.
 */
final readonly class TakeoverTextWriter
{
    /**
     * How many messages it gets at most.
     */
    private const int LIMIT = 40;

    /**
     * How long those messages are at most together, so they fit in the overview beside its other texts.
     */
    private const int BYTES_LIMIT = 8_000;

    public function __construct(
        private AgentSessionReader $sessions,
        private InboxesApi $inboxes,
        private MessageWriterReader $writers,
    ) {}

    /**
     * What was written in the inbox since the agent's last turn with its driver; none when that was its last turn, and
     * for an agent that never had one.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function textFor(Actor $actor, string $inboxId): Option
    {
        $agent = Agent::query()->forActor($actor)->option();

        return $agent
            ->filter(fn (Agent $found): bool => $this->sessions->isBackFromAnother($actor, $found->driver))
            ->map($this->missedBy(?, $inboxId))
            ->filter(static fn (Collection $messages): bool => $messages->isNotEmpty())
            ->map($this->textOf(?, __('agents.messages.takeover_text.opening')));
    }

    /**
     * What the agent missed in the inbox, or else the newest messages there; none for an agent that wrote nothing there
     * yet, as the first message reaches it by itself.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function lastWordsFor(Actor $actor, string $inboxId): Option
    {
        return $this->textFor($actor, $inboxId)->orElse($this->newestTextFor($actor, $inboxId));
    }

    /**
     * The newest messages of the inbox; none when the agent wrote none of them.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @return Option<string>
     */
    private function newestTextFor(Actor $actor, string $inboxId): Option
    {
        $newest = $this->inboxes->findMessages(MessageFilters::inInbox($inboxId)->seenBy($actor)->last(self::LIMIT));

        $hasSpoken = $newest->contains(
            static fn (MessageContract $message): bool => $message->actorId === $actor->actorId(),
        );

        return Option::when($hasSpoken, $newest)
            ->map(fn (Collection $messages): string => $this->textOf($messages, __('agents.messages.last_words')));
    }

    /**
     * What was written in the inbox since the agent's last turn with its driver, or all of it when it never had one.
     *
     * @param  Agent  $agent
     * @param  string  $inboxId
     * @return Collection<string, covariant MessageContract>
     */
    private function missedBy(Agent $agent, string $inboxId): Collection
    {
        $filters = MessageFilters::inInbox($inboxId)->seenBy($agent)->last(self::LIMIT);
        $missed = $this->sessions->lastTurnOn($agent, $agent->driver)->map($filters->since(...))->getOrElse($filters);

        return $this->inboxes->findMessages($missed);
    }

    /**
     * The messages after the opening, each after its writer, with words from outside as a quote. The oldest that do not
     * fit are counted.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  string  $opening
     * @return string
     */
    private function textOf(Collection $messages, string $opening): string
    {
        $writers = $this->writers->writersOf($messages->pluck('actorId')->unique()->values()->all());

        $lines = $messages->map(
            static fn (MessageContract $message): string => $writers[$message->actorId]->lineOf($message->body),
        )->values()->all();

        $texts = [$opening];
        $newest = self::newestOf($lines);
        $leftOut = count($lines) - count($newest);

        if ($leftOut > 0) {
            $texts[] = trans_choice('agents.messages.takeover_text.left_out', $leftOut);
        }

        return implode("\n\n", [...$texts, ...$newest]);
    }

    /**
     * The newest lines that fit together, in their order; the last one is always there, cut off when it is too long.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function newestOf(array $lines): array
    {
        $newest = [];
        $bytes = 0;

        foreach (array_reverse($lines) as $line) {
            $bytes += strlen($line);

            if ($bytes > self::BYTES_LIMIT) {
                break;
            }

            array_unshift($newest, $line);
        }

        if ($newest === []) {
            return [mb_strcut(array_last($lines), 0, self::BYTES_LIMIT).'…'];
        }

        return $newest;
    }
}
