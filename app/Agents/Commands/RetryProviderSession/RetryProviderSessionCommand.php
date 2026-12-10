<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetryProviderSession;

use App\Agents\AgentCommand;

/**
 * The owner resumes the same provider session once more after its provider refused it: the work held back is offered
 * again, and the next start resumes the session it kept.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class RetryProviderSessionCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
