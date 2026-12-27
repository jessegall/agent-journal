<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\SessionSettings;
use Illuminate\Container\Attributes\Bind;

/**
 * Sends a prompt to an actor's driver: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
#[Bind(Sessions\SessionRunner::class)]
interface SessionRunner
{
    /**
     * The steps the agent's start takes; none when its driver is open already. A start that would cut off what the agent
     * still runs, such as a command in the background of its container, is refused.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @return list<StartStep>
     *
     * @throws StartNotReady while the image the agent runs on is still being built
     */
    public function stepsOf(Actor $agent, SessionSettings $settings): array;

    /**
     * Refuses while the image the agent runs on with the driver is not built yet, and has it built.
     *
     * @param  Actor  $agent
     * @param  class-string<Driver>  $driver
     *
     * @throws StartNotReady
     * @throws DomainRefusal when the image cannot be built
     */
    public function assertImageReady(Actor $agent, string $driver): void;

    /**
     * Sends the agent the prompt and returns its reply with the run it worked in, if it gave one, resuming its session on
     * the driver when it has one.
     * The given work is done once the driver runs and takes the prompt, so never for a turn that did not start.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery  told when the driver took the prompt
     * @return Option<TurnReply>
     *
     * @throws TurnFailed when the driver ended the turn as failed, and nobody stopped it
     */
    public function request(Actor $agent, SessionSettings $settings, string $prompt, PromptDelivery $delivery): Option;
}
