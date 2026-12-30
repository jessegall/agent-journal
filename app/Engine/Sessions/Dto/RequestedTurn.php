<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Sessions\SessionSettings;

/**
 * A turn an agent is to make: the prompt, and the settings its session runs with.
 */
final readonly class RequestedTurn
{
    /**
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery  told when the driver took the prompt
     */
    public function __construct(
        public Actor $agent,
        public SessionSettings $settings,
        public string $prompt,
        public PromptDelivery $delivery,
    ) {}

    /**
     * The id of the agent that is to make the turn.
     */
    public function actorId(): string
    {
        return $this->agent->actorId();
    }
}
