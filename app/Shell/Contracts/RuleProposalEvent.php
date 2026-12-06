<?php

declare(strict_types=1);

namespace App\Shell\Contracts;

use App\Shell\ShellEntity;
use App\States\Contracts\Events\Event;

/**
 * A change to a rule proposal: every event of it implements this, so a listener typed on it receives them all.
 */
interface RuleProposalEvent extends Event, ShellEntity
{
    public string $proposalId { get; }
}
