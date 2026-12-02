<?php

declare(strict_types=1);

namespace App\Processes;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\CommandRules\Models\CommandRequest;
use App\CommandRules\Policies\ProcessAdministrationPolicy;

/**
 * Whether the caller administers processes, so it may act on another actor's runs, requests and proposals.
 */
final readonly class ProcessAdministration
{
    public function __construct(private CurrentAuthorizer $authorizer) {}

    public function isGrantedToCaller(): bool
    {
        $granted = $this->authorizer->filterActions(
            ProcessAdministrationPolicy::class,
            CommandRequest::class,
            [AccessType::Edit],
        );

        return $granted !== [];
    }
}
