<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What came of giving an agent a program of the catalogue: it starts on it from now on, or why it does not.
 */
final readonly class AgentProgramAnswered implements BusMessage
{
    /**
     * @param  string  $agentActorId
     * @param  string  $program  the key of the catalogue entry
     * @param  string  $allowedByActorId  the user who allowed it
     * @param  Option<string>  $failure  why the agent did not get it; none when it has it
     */
    public function __construct(
        public string $agentActorId,
        public string $program,
        public string $allowedByActorId,
        public Option $failure = new None(),
    ) {}
}
