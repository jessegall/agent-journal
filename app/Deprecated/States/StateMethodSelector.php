<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Contracts\HookInput;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\ScriptedMomentRunner;
use App\Deprecated\States\Declarations\StateMethod;
use App\Deprecated\States\Declarations\StateMethodRegistry;
use App\Deprecated\States\Frames\Frame;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\SelectedStateMethod;
use App\Deprecated\States\StateParticipant;
use App\Deprecated\States\AgentState;

/**
 * Selects every live frame of the starting snapshot whose state declares the method, top first.
 *
 * @deprecated
 */
final readonly class StateMethodSelector
{
    public function __construct(private StateMethodRegistry $methods) {}

    /**
     * @return Generator<int, list<SelectedStateMethod>>
     */
    public function forHook(AgentStack $stack, HookInput $input): Generator
    {
        $reversed = array_reverse($stack->frames());
        $frames = array_filter($reversed, static fn ($frame) => $frame->isLive());

        foreach ($frames as $frame) {
            $selected = [];

            foreach ($frame->participants() as $slot => $receiver) {
                foreach ($this->hookMethodOf($receiver, $input) as $method) {
                    $selected[] = new SelectedStateMethod($frame, $method, $receiver, $slot);
                }
            }

            yield $selected;
        }
    }

    /**
     * @return Option<StateMethod>
     */
    private function hookMethodOf(StateParticipant $receiver, HookInput $input): Option
    {
        if ($this->isScripted($receiver)) {
            return new Some(StateMethod::scripted($receiver::class, 'handleHook'));
        }

        return Option::fromArraysValue($this->methods->forState($receiver::class), $input->methodName());
    }

    /**
     * @return list<SelectedStateMethod>
     */
    public function forEvent(AgentStack $stack, Event $event): array
    {
        $selected = [];

        foreach (array_reverse($stack->frames()) as $frame) {
            if (! $this->frameListens($frame, $event)) {
                continue;
            }

            foreach ($frame->participants() as $slot => $receiver) {
                foreach ($this->listeningMethod($receiver, $event) as $method) {
                    $selected[] = new SelectedStateMethod($frame, $method, $receiver, $slot);
                }
            }
        }

        return $selected;
    }

    /**
     * @return Option<SelectedStateMethod>
     */
    public function stateEvent(Frame $frame, Event $event): Option
    {
        if (! $this->frameListens($frame, $event)) {
            return None::create();
        }

        return $this->listeningMethod($frame->state, $event)
            ->map(fn (StateMethod $method) => new SelectedStateMethod($frame, $method, $frame->state, 0));
    }

    /**
     * @phpstan-assert-if-true AgentState&ScriptedMomentRunner $receiver
     */
    private function isScripted(StateParticipant $receiver): bool
    {
        return $receiver instanceof AgentState && $receiver instanceof ScriptedMomentRunner;
    }

    private function frameListens(Frame $frame, Event $event): bool
    {
        return $frame->isLive() && $frame->state->listensTo($event);
    }

    /**
     * @return Option<StateMethod>
     */
    private function listeningMethod(StateParticipant $receiver, Event $event): Option
    {
        if ($this->isScripted($receiver)) {
            return new Some(StateMethod::scripted($receiver::class, 'handleFact'));
        }

        return $this->methods->methodFor($receiver::class, $event)
            ->filter(fn () => $receiver instanceof AgentState || $receiver->listensTo($event));
    }
}
