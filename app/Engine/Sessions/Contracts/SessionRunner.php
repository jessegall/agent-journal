<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\SessionSettings;

/**
 * Sends a prompt to an actor's program: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
interface SessionRunner
{
    /**
     * Refuses a turn whose start would cut off what the agent still runs, such as a command in the background of its
     * container.
     */
    public function assertStartable(Actor $agent, SessionSettings $settings): void;

    /**
     * Sends the agent the prompt and returns its reply with the run it worked in, if it gave one, resuming its session on
     * the driver when it has one.
     * The given work is done once the program runs and takes the prompt, so never for a turn that did not start.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery  told when the program took the prompt
     * @return Option<TurnReply>
     */
    public function request(Actor $agent, SessionSettings $settings, string $prompt, PromptDelivery $delivery): Option;
}
