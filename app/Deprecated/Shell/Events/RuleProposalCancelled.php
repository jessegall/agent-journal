<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\RuleProposalEvent;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A command rule proposal was cancelled by its author.
 *
 * @deprecated
 */
final readonly class RuleProposalCancelled implements RuleProposalEvent, ShellEvent
{
    public function __construct(
        public string $proposalId,
    ) {}
}
