<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\RuleProposalEvent;

/**
 * A rule proposal was refused.
 *
 * @deprecated
 */
final readonly class RuleProposalRefusedByOwner implements RuleProposalEvent, ShellEvent
{
    public function __construct(public string $proposalId) {}
}
