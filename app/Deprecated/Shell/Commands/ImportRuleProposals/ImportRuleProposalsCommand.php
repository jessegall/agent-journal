<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ImportRuleProposals;

use App\Deprecated\Shell\Data\ImportedProposalReceipt;
use App\Deprecated\Shell\ShellCommand;

/**
 * An agent or a user imports a repository's declaration file: its text becomes proposals awaiting review, never
 * active rules.
 *
 * @extends ShellCommand<ImportedProposalReceipt>
 *
 * @deprecated
 */
final readonly class ImportRuleProposalsCommand extends ShellCommand
{
    public function __construct(public string $declarations, public string $projectSelectionKey) {}
}
