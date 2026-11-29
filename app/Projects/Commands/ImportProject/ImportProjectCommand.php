<?php

declare(strict_types=1);

namespace App\Projects\Commands\ImportProject;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner loads a public Git repository into a project the journal hosts: the import is reserved on the journal's
 * host under the owner's request key and cloned once this commits. The answer is the import's id.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ImportProjectCommand extends Command
{
    public function __construct(public string $requestKey, public string $repository) {}
}
