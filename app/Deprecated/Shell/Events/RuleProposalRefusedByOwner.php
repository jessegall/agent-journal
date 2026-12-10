<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\RuleProposalEvent;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A rule proposal was refused.
 *
 * @deprecated
 */
final readonly class RuleProposalRefusedByOwner implements RuleProposalEvent, ShellEvent
{
    public function __construct(public string $proposalId) {}
}
