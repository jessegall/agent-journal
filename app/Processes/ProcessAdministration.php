<?php

declare(strict_types=1);

namespace App\Processes;

use App\Agents\Enums\AccessType;
use App\Shell\Models\ShellRequest;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Whether the caller administers processes, so it may act on another actor's runs, requests and proposals.
 */
final readonly class ProcessAdministration
{
    public function __construct(private Gate $authorizer) {}

    public function isGrantedToCaller(): bool
    {
        return $this->authorizer->allows(AccessType::AdministerProcesses->ability(), ShellRequest::class);
    }
}
