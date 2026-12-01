<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartGithubCliConnect;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner connects GitHub through the GitHub CLI signed in on their machine: the machine's host is asked for gh's
 * token in a short run. The answer is the run's instruction, which AttachGithubCliCommand reads once answered.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class StartGithubCliConnectCommand extends Command {}
