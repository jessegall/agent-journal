<?php

declare(strict_types=1);

namespace App\Processes\Events;

/**
 * An event its own subject never names: only the Shell raises it, so it belongs in App\Shell\Events.
 */
final readonly class ProposalApproved
{
    public function __construct(public string $proposalId) {}
}
