<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\HookCall;

/**
 * What hears an actor's hooks and events on its stack, a state or one of its behaviours: each moment's method yields
 * answers, context lines, child states and commands, and yields nothing unless it is overridden. An event is heard by a
 * method named on<Event> taking it.
 */
abstract class StateReceiver
{
    // ----------[ Hooks ]----------

    /**
     * What the state yields when a session starts.
     *
     * @return iterable<mixed>
     */
    public function onSessionStarted(HookCall $call): iterable
    {
        return [];
    }

    /**
     * What the state yields when a prompt is submitted.
     *
     * @return iterable<mixed>
     */
    public function onPromptSubmitted(HookCall $call): iterable
    {
        return [];
    }

    /**
     * What the state yields when a tool is requested.
     *
     * @return iterable<mixed>
     */
    public function onToolRequested(HookCall $call): iterable
    {
        return [];
    }

    /**
     * What the state yields when a tool has finished.
     *
     * @return iterable<mixed>
     */
    public function onToolFinished(HookCall $call): iterable
    {
        return [];
    }

    /**
     * What the state yields when a stop is requested.
     *
     * @return iterable<mixed>
     */
    public function onStopRequested(HookCall $call): iterable
    {
        return [];
    }

    /**
     * What the state yields when a session ends.
     *
     * @return iterable<mixed>
     */
    public function onSessionEnded(HookCall $call): iterable
    {
        return [];
    }
}
