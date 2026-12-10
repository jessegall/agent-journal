<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetryProviderSession;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * The owner resumes the same provider session once more after its provider refused it: the work held back is offered
 * again, and the next start resumes the session it kept.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class RetryProviderSessionCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
