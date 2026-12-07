<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Concerns\TargetsSessionStack;
use App\Bus\Contracts\AgentStackCommand;

/**
 * A terminal session's turn state offers waiting work at a stop of its running turn, which takes the work's origins: only
 * that state runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(OfferTurnWorkHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class OfferTurnWorkCommand extends AgentCommand implements AgentStackCommand
{
    use TargetsSessionStack;

    /**
     * @param  list<string>  $originKeys
     */
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $turnId,
        public array $originKeys,
    ) {}
}
