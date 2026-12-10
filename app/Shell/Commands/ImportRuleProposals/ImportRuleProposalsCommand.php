<?php

declare(strict_types=1);

namespace App\Shell\Commands\ImportRuleProposals;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ImportedProposalReceipt;
use App\Shell\ShellCommand;

/**
 * An agent or a user imports a repository's declaration file: its text becomes proposals awaiting review, never
 * active rules.
 *
 * @extends ShellCommand<ImportedProposalReceipt>
 */
#[HandledBy(ImportRuleProposalsHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Create)]
final readonly class ImportRuleProposalsCommand extends ShellCommand
{
    public function __construct(public string $declarations, public ProjectSelection $projects) {}
}
