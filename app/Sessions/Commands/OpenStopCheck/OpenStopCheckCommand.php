<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopCheck;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Concerns\TargetsSessionStack;
use App\Bus\Contracts\AgentStackCommand;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\SessionCommand;

/**
 * Opens the attempt of a stop the session's profile checks; with no stop conditions it passes at once and its
 * work is certified.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(OpenStopCheckHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class OpenStopCheckCommand extends SessionCommand implements AgentStackCommand
{
    use TargetsSessionStack;

    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $stopId,
    ) {}

    public function stop(): StopIdentity
    {
        return new StopIdentity($this->agentId, $this->sessionId, $this->stopId);
    }
}
