<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\HookCall;

/**
 * A state or one of its behaviours: its hook methods yield answers, context lines, child states and commands, and a
 * method named on<Event> handles that event.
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
