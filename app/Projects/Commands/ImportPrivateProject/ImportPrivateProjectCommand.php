<?php

declare(strict_types=1);

namespace App\Projects\Commands\ImportPrivateProject;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner loads a repository through one of their connected accounts into a project the journal hosts: the import
 * is reserved under the owner's request key, bound to the account and the instance it was approved for, and cloned
 * once this commits. The answer is the import's id.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ImportPrivateProjectCommand extends Command
{
    public function __construct(public string $requestKey, public string $repository, public string $accountId) {}
}
