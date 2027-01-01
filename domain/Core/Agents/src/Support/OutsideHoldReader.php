<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts\OutsideHold;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether words from outside hold an agent.
 */
#[Scoped]
final readonly class OutsideHoldReader
{
    public function __construct(
        private KnownFrameReader $frames,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private ActorOriginReader $origins,
    ) {}

    /**
     * Whether the agent's turn on words from outside still runs.
     */
    public function isInOutsideTurn(string $actorId): bool
    {
        return array_any($this->holdsOf($actorId), static fn (OutsideHold $hold): bool => $hold->isInOutsideTurn());
    }

    /**
     * Whether notices and reports stay held for the agent.
     */
    public function keepsNews(string $actorId): bool
    {
        return array_any($this->holdsOf($actorId), static fn (OutsideHold $hold): bool => $hold->keepsNews());
    }

    /**
     * The lines that say which words from outside the agent got.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function warningsOf(string $actorId): array
    {
        $lines = [];

        foreach ($this->holdsOf($actorId) as $hold) {
            array_push($lines, ...$hold->warning());
        }

        return $lines;
    }

    /**
     * Whether the prompt of the call gives the agent a message from outside.
     */
    public function isOutsidePrompt(HookCall $call): bool
    {
        if (! $this->isAnyoneOutside()) {
            return false;
        }

        $messageIds = MessageTextWriter::messageIdsIn((string) $call->promptText());

        if ($messageIds === []) {
            return false;
        }

        $filters = MessageFilters::all()->only($messageIds);
        $messages = $this->inboxes->findMessages($filters, new MessageHeaders());
        $writerIds = $messages->pluck('actorId')->unique()->values()->all();

        return $this->origins->originsOf($writerIds) !== [];
    }

    /**
     * Whether the prompt of the call gets a message from outside, in its words or beside them.
     */
    public function isWithOutsideWords(string $actorId, HookCall $call): bool
    {
        if ($this->isOutsidePrompt($call)) {
            return true;
        }

        $states = $this->frames->statesLike($this->actors->actorOf($actorId), HeldNoticesState::class);

        return array_any(
            $states,
            static fn (object $state): bool => $state instanceof HeldNoticesState && $state->givesOutsideWords($call),
        );
    }

    /**
     * Whether anyone from outside is known, without which nothing holds anyone.
     */
    private function isAnyoneOutside(): bool
    {
        return $this->origins->actorIdsFromElsewhere() !== [];
    }

    /**
     * The holds on the agent.
     *
     * @param  string  $actorId
     * @return list<OutsideHold>
     */
    private function holdsOf(string $actorId): array
    {
        if (! $this->isAnyoneOutside()) {
            return [];
        }

        $states = $this->frames->statesLike($this->actors->actorOf($actorId), OutsideHold::class);

        return array_values(array_filter($states, static fn (object $state): bool => $state instanceof OutsideHold));
    }
}
