<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Bus\Contracts\AgentStackCommand;
use App\States\Data\StackTarget;

/**
 * A terminal session's turn state offers waiting work at a stop of its running turn, which takes the work's origins: only
 * that state runs it.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class OfferTurnWorkCommand extends Command implements AgentStackCommand
{
    /**
     * @param  list<string>  $originKeys
     */
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $turnId,
        public array $originKeys,
    ) {}

    public function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
