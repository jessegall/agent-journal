<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\CancelRuleProposal;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The author of a proposal takes it back before review; it stays readable as history.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class CancelRuleProposalCommand extends ShellCommand
{
    public function __construct(public string $proposalId) {}
}
