<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\AgentSessionReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Writes what an agent missed in an inbox while it worked with another program, for the first turn it is back.
 */
final readonly class TakeoverTextWriter
{
    /**
     * How many messages it gets at most.
     */
    private const int LIMIT = 40;

    public function __construct(
        private AgentSessionReader $sessions,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
    ) {}

    /**
     * What was written in the inbox since the agent's last turn with its program; none when that was its last turn, and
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
            ->map($this->missedBy(?, $actor, $inboxId))
            ->filter(static fn (Collection $messages): bool => $messages->isNotEmpty())
            ->map($this->textOf(...));
    }

    /**
     * What was written in the inbox since the agent's last turn with its program, or all of it when it never had one.
     *
     * @param  Agent  $agent
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @return Collection<string, covariant MessageContract>
     */
    private function missedBy(Agent $agent, Actor $actor, string $inboxId): Collection
    {
        $seen = MessageFilters::inInbox($inboxId)->seenBy($actor)->last(self::LIMIT);
        $missed = $this->sessions->lastTurnOn($actor, $agent->driver)->map($seen->since(...))->getOrElse($seen);

        return $this->inboxes->findMessages($missed);
    }

    /**
     * The messages after the opening, each after the name of its writer.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return string
     */
    private function textOf(Collection $messages): string
    {
        $writerIds = $messages->pluck('actorId')->unique()->values()->all();
        $names = $this->names->namesOf($writerIds);

        $lines = $messages->map(
            static fn (MessageContract $message): string => "{$names[$message->actorId]}: {$message->body}",
        );

        return implode("\n\n", [__('agents.messages.takeover_text.opening'), ...$lines->all()]);
    }
}
