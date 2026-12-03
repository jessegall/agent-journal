<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Contracts\HookInput;
use App\Scripts\Contracts\ScriptedMoments;
use App\States\Contracts\Events\Event;
use App\States\Declarations\StateMethod;
use App\States\Declarations\StateMethods;
use Closure;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Selects every live frame of the starting snapshot whose state declares the method, top first.
 */
final readonly class StateMethodSelector
{
    public function __construct(private StateMethods $methods) {}

    /**
     * @return list<SelectedStateMethod>
     */
    public function forHook(AgentStack $stack, HookInput $input): array
    {
        return $this->select($stack, fn (AgentState $state) => $this->hookMethodOf($state, $input));
    }

    /**
     * @return Option<StateMethod>
     */
    private function hookMethodOf(AgentState $state, HookInput $input): Option
    {
        if ($state instanceof ScriptedMoments) {
            return new Some(StateMethod::scripted($state::class, 'handleHook'));
        }

        return Option::fromArraysValue($this->methods->forState($state::class), $input->methodName());
    }

    /**
     * @return list<SelectedStateMethod>
     */
    public function forEvent(AgentStack $stack, Event $event): array
    {
        return $this->select(
            $stack,
            fn (AgentState $state) => $this->listeningMethod($state, $event),
        );
    }

    /**
     * @param  Closure(AgentState): Option<StateMethod>  $methodOf
     * @return list<SelectedStateMethod>
     */
    private function select(AgentStack $stack, Closure $methodOf): array
    {
        $selected = [];

        foreach (array_reverse($stack->frames()) as $frame) {
            if (! $frame->isLive()) {
                continue;
            }

            foreach ($methodOf($frame->state) as $method) {
                $selected[] = new SelectedStateMethod($frame, $method);
            }
        }

        return $selected;
    }

    /**
     * @return Option<StateMethod>
     */
    private function listeningMethod(AgentState $state, Event $event): Option
    {
        if ($state instanceof ScriptedMoments && $state->listensTo($event)) {
            return new Some(StateMethod::scripted($state::class, 'handleFact'));
        }

        return $this->methods->methodFor($state::class, $event)
            ->filter(fn () => $state->listensTo($event));
    }
}
