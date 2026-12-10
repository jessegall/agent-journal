<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * A terminal session's turn state offers waiting work at a stop of its running turn, which takes the work's origins: only
 * that state runs it.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class OfferTurnWorkCommand extends AgentCommand
{
    /**
     * @param  list<string>  $originKeys
     */
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public array $originKeys,
    ) {}
}
