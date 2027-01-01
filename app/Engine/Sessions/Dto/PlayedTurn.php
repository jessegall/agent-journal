<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\TurnCollector;

/**
 * A requested turn in the run it is played in: how its driver starts there, and what is collected of it.
 */
final readonly class PlayedTurn
{
    /**
     * @param  RequestedTurn  $request
     * @param  DriverStartOptions  $start
     * @param  RunOrigin  $origin
     * @param  TurnCollector  $collector
     * @param  Option<string>  $signInDigest  that of the saved login as the run started; none when it is lent no copy
     */
    public function __construct(
        public RequestedTurn $request,
        public DriverStartOptions $start,
        public RunOrigin $origin,
        public TurnCollector $collector,
        public Option $signInDigest = new None(),
    ) {}

    /**
     * Who is told that the driver took the prompt: who asked for the turn, and the collector of this one.
     */
    public function delivery(): PromptDelivery
    {
        return $this->request->delivery->alsoTakenBy($this->collector->takePrompt(...));
    }
}
