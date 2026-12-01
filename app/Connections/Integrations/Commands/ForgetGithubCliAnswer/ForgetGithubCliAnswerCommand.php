<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ForgetGithubCliAnswer;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The run that asked the machine's gh for its token lets go of what it printed, in a transaction of its own, so the
 * token is gone whether its connection was made or refused.
 *
 * @extends Command<void>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ForgetGithubCliAnswerCommand extends Command
{
    public function __construct(public string $instructionId) {}
}
