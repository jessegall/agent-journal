<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\AttachGithubCli;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner's GitHub account is connected from the token the machine's gh printed in the run of the instruction:
 * GitHub names the account and the token is sealed. The answer is the account.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class AttachGithubCliCommand extends Command
{
    public function __construct(public string $instructionId) {}
}
