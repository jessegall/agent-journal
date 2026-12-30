<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * Keeps what an actor was given since its context began, so that it is not given the same text again.
 */
#[State(Actor::class, 'engine.given_text', uniqueBy: new Some([]))]
final class GivenTextState extends ActorState
{
    /**
     * The most marks kept; the oldest goes first, and its text is given again.
     */
    private const int MARKS_LIMIT = 100;

    /**
     * How far or in which version each text was given, by its key.
     *
     * @var array<string, string>
     */
    public array $marks = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if (! $incoming instanceof self) {
            return;
        }

        $kept = array_diff_key($this->marks, $incoming->marks);

        $this->marks = array_slice([...$kept, ...$incoming->marks], -self::MARKS_LIMIT, null, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->marks === [];
    }

    /**
     * The mark of what was given under the key; none when it was not.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function markOf(string $key): Option
    {
        return Option::fromArraysValue($this->marks, $key);
    }

    /**
     * Forgets all, as a new or compacted context holds nothing.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->marks = [];

        return [];
    }

    /**
     * Forgets all as a native child ends, as what it was given is not in the actor's context.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::NativeStopped)]
    public function onNativeStopped(HookCall $call): array
    {
        $this->marks = [];

        return [];
    }
}
